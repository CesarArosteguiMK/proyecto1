<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/core/Model.php';
require_once dirname(__DIR__) . '/models/Atlas.php';

final class AtlasPresupuestoReajusteMasivoTest extends TestCase
{
    private string $view;
    private string $controller;
    private string $model;

    protected function setUp(): void
    {
        $backend = dirname(__DIR__);
        $this->view = (string)file_get_contents($backend . '/views/atlas_presupuestos.php');
        $this->controller = (string)file_get_contents($backend . '/controllers/Atlas.php');
        $this->model = (string)file_get_contents($backend . '/models/Atlas.php');
    }

    public function testUploadOnlyAnalyzesAndKeepsTheParsedRowsOnTheServer(): void
    {
        $this->assertStringContainsString(
            'AtlasDAO::analizarReajustePresupuestoMensual',
            $this->controller
        );
        $this->assertStringContainsString(
            "\$_SESSION['atlas_presupuesto_reajustes']",
            $this->controller
        );
        $this->assertStringContainsString("'filas' => \$filas", $this->controller);
        $this->assertStringContainsString('Analizar archivo', $this->view);
    }

    public function testLargeAnalysisHasEstimatedProgressAndPagedRendering(): void
    {
        $this->assertStringContainsString('Tiempo estimado:', $this->view);
        $this->assertStringContainsString('atlasPresAnalisisProgreso', $this->view);
        $this->assertStringContainsString('Ya falta poco, estamos preparando el comparativo', $this->view);
        $this->assertStringContainsString('comparativoPorPagina: 50', $this->view);
        $this->assertStringContainsString('registros.slice(inicio, inicio + this.comparativoPorPagina)', $this->view);
        $this->assertStringContainsString('renderPaginacionComparativoReajuste', $this->view);
        $this->assertStringContainsString('window.requestAnimationFrame', $this->view);
        $this->assertStringContainsString('retry: 0,', $this->view);
    }

    public function testBulkAnalysisReusesTheDistributorStatusAlreadyLoadedWithTheCatalog(): void
    {
        $this->assertStringContainsString("COALESCE(d.estatus, 'activo') AS distribuidor_estatus", $this->model);
        $this->assertStringContainsString('?array $distribuidor = null', $this->model);
        $this->assertStringContainsString(
            "\$distribuidor['estatus'] ?? \$distribuidor['distribuidor_estatus'] ?? null",
            $this->model
        );
        $this->assertGreaterThanOrEqual(2, substr_count($this->model, '$sucursalReferencia'));
    }

    public function testConfirmationUsesAnOpaqueTokenAndAnExplicitReason(): void
    {
        $this->assertStringContainsString(
            'public function confirmarReajustePresupuesto()',
            $this->controller
        );
        $this->assertStringContainsString(
            'AtlasDAO::confirmarReajustePresupuestoMensual',
            $this->controller
        );
        $this->assertStringContainsString(
            "endpoint: '/Atlas/confirmarReajustePresupuesto'",
            $this->view
        );
        $this->assertStringContainsString('Confirmar reajuste', $this->view);
        $this->assertStringContainsString('motivo', $this->view);
    }

    public function testConfirmationIsNeverRetriedAndOnlyChangedRowsArePersisted(): void
    {
        $confirmationStart = strpos($this->view, "endpoint: '/Atlas/confirmarReajustePresupuesto'");
        $confirmationEnd = strpos($this->view, 'cerrarModalComparativo()', $confirmationStart);
        $this->assertNotFalse($confirmationStart);
        $this->assertNotFalse($confirmationEnd);
        $confirmationBlock = substr($this->view, $confirmationStart, $confirmationEnd - $confirmationStart);
        $this->assertStringContainsString('retry: 0,', $confirmationBlock);

        $importStart = strpos($this->model, 'public static function importarPresupuestoMensual');
        $skipUnchanged = strpos(
            $this->model,
            'if ($esReajusteMasivo && !$cambioMeta && !$cambioDatos)',
            $importStart
        );
        $catalogUpdate = strpos($this->model, 'UPDATE atlas_catalogo_sucursales', $skipUnchanged);
        $detailUpsert = strpos($this->model, 'INSERT INTO atlas_presupuesto_sucursal_detalle', $skipUnchanged);
        $this->assertNotFalse($importStart);
        $this->assertNotFalse($skipUnchanged);
        $this->assertNotFalse($catalogUpdate);
        $this->assertNotFalse($detailUpsert);
        $this->assertLessThan($catalogUpdate, $skipUnchanged);
        $this->assertLessThan($detailUpsert, $skipUnchanged);
        $this->assertStringContainsString("'registros_persistidos' => \$registrosPersistidos", $this->model);
        $this->assertStringContainsString(
            "'registros_sin_cambios' => max(0, \$importadas - max(0, \$registrosPersistidos - \$desactivadasRegistradas))",
            $this->model
        );
        $this->assertStringContainsString('>Aplicadas</span>', $this->view);
        $this->assertStringContainsString('resumen.registros_persistidos', $this->view);
    }

    public function testAdjustmentReasonRemainsEditableWithoutBypassingConfirmationGuards(): void
    {
        $this->assertStringContainsString('motivo.disabled = false;', $this->view);
        $this->assertStringNotContainsString('motivo.disabled = !puedeConfirmar;', $this->view);
        $this->assertStringContainsString(
            'boton.disabled = !(puedeConfirmar && tieneToken && motivo.length >= 5);',
            $this->view
        );
    }

    public function testBudgetModalsAreMountedAtBodyBeforeBootstrapInitialization(): void
    {
        $mountCall = strpos($this->view, 'this.mountModalsAtBody();');
        $bootstrapInit = strpos(
            $this->view,
            "this.modalImport = new bootstrap.Modal(document.getElementById('modalAtlasPresupuestoImportar'));"
        );

        $this->assertNotFalse($mountCall);
        $this->assertNotFalse($bootstrapInit);
        $this->assertLessThan($bootstrapInit, $mountCall);
        $this->assertStringContainsString('document.body.appendChild(modal);', $this->view);
    }

    public function testMissingRowsInAnExistingMonthBecomeReviewedBudgetRemovals(): void
    {
        $this->assertStringContainsString(
            'Las sucursales que ya no vienen en el Excel se retiraran del presupuesto mensual; sus creditos y cash se descontaran al confirmar el reajuste.',
            $this->model
        );
        $this->assertStringContainsString("'puede_confirmar' => \$puedeConfirmar ? 1 : 0", $this->model);
        $this->assertStringContainsString("(\$presupuestoId > 0 ? 'bajas' : 'faltantes')", $this->model);
        $this->assertStringContainsString("'advertencias' => \$advertencias", $this->model);
        $this->assertStringContainsString("'tipo' => 'baja'", $this->model);
        $this->assertStringContainsString("['eliminada_del_presupuesto' => 1]", $this->model);
        $this->assertStringContainsString("'bajas' => \$bajas", $this->model);
        $this->assertStringContainsString("'creditos_retirados' => \$creditosRetirados", $this->model);
        $this->assertStringContainsString("'cash_retirado' => \$cashRetirado", $this->model);
        $this->assertStringContainsString('UPDATE atlas_presupuesto_sucursal_detalle', $this->model);
        $this->assertStringContainsString("'reajuste_baja_sucursal'", $this->model);
        $this->assertStringContainsString(
            'if ($esRecarga && $detallesAnteriores) {',
            $this->model
        );
        $this->assertStringNotContainsString('$preservadasPorFk', $this->model);
        $this->assertStringContainsString('Bajas de presupuesto', $this->view);
        $this->assertStringContainsString('Se retira del presupuesto mensual', $this->view);
        $this->assertStringContainsString('El catálogo de sucursales permanece intacto.', $this->view);
        $this->assertStringContainsString('Sucursales retiradas del presupuesto', $this->controller);
        $this->assertStringContainsString('Motivo registrado:', $this->controller);
    }

    public function testInitialLoadStillDoesNotDeletePermanentCatalogRecords(): void
    {
        $this->assertStringContainsString(
            'Las sucursales ausentes simplemente no se crearan en este presupuesto; la ausencia no se interpreta como una orden de eliminacion.',
            $this->model
        );
        $this->assertStringContainsString(
            'Los catalogos permanentes de sucursales y distribuidores permanecen intactos.',
            $this->controller
        );
        $this->assertStringNotContainsString('DELETE FROM atlas_catalogo_sucursales', $this->model);
        $this->assertStringNotContainsString('DELETE FROM atlas_catalogo_distribuidores', $this->model);
    }

    public function testOperationalWarningsDoNotBlockValidBudgetChanges(): void
    {
        $this->assertStringContainsString(
            'Las PK nuevas se agregaran al presupuesto mensual y se registraran permanentemente',
            $this->model
        );
        $this->assertStringContainsString(
            "'asignaciones' => [count(\$erroresAsignacion), 'El presupuesto puede cargarse, pero esas filas no actualizaran la asignacion operativa; se conservara la actual cuando exista.']",
            $this->model
        );
        $this->assertStringContainsString(
            '&& ($duplicadas || $omitidasInvalidas > 0)',
            $this->model
        );
        $this->assertStringContainsString('const advertencias = Array.isArray(datos.advertencias)', $this->view);
        $this->assertStringContainsString('Puedes confirmar el reajuste', $this->view);
    }

    public function testNewBranchPksAreLoadedIntoTheMonthlyBudgetInsteadOfBeingDiscarded(): void
    {
        $this->assertStringContainsString("'alta_presupuesto'", $this->model);
        $this->assertStringContainsString("'altas_fuera_catalogo'", $this->model);
        $this->assertStringContainsString("'fuera_catalogo' => \$sucursalCatalogo ? 0 : 1", $this->model);
        $this->assertStringContainsString('sucursal(es) nueva(s) se agregaron al presupuesto mensual y a sus catálogos.', $this->view);
        $this->assertStringNotContainsString('extra no venían en el template y no se cargaron', $this->view);
    }

    public function testInactiveCatalogBranchesRemainBlockedAndExcelAmountsUseDatabasePrecision(): void
    {
        $this->assertStringContainsString(
            'La sucursal existe en el catalogo, pero esta inactiva.',
            $this->model
        );
        $this->assertStringContainsString('decimalPresupuestoPersistible', $this->model);
        $this->assertStringContainsString('nullableDecimalPresupuestoPersistible', $this->model);
        $this->assertStringContainsString('PHP_ROUND_HALF_UP', $this->model);
    }

    public function testNewBranchesAndDistributorsArePersistedInTheirPermanentCatalogs(): void
    {
        $this->assertStringContainsString('function asegurarDistribuidorDesdePresupuesto', $this->model);
        $this->assertStringContainsString('function asegurarSucursalDesdePresupuesto', $this->model);
        $this->assertStringContainsString('function sincronizarCatalogosDesdePresupuestos', $this->model);
        $this->assertStringContainsString('INSERT INTO atlas_catalogo_distribuidores', $this->model);
        $this->assertStringContainsString('INSERT INTO atlas_catalogo_sucursales', $this->model);
        $this->assertStringContainsString("'presupuesto_excel'", $this->model);
        $this->assertGreaterThanOrEqual(
            2,
            substr_count($this->model, 'ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)')
        );
        $this->assertStringContainsString("'catalogo_sucursales_creadas' => \$catalogoSucursalesCreadas", $this->model);
        $this->assertStringContainsString("'catalogo_distribuidores_creados' => \$catalogoDistribuidoresCreados", $this->model);
        $this->assertStringContainsString("'detalle_catalogo_sucursales_creadas' => \$detalleCatalogoSucursalesCreadas", $this->model);
        $this->assertStringContainsString("'detalle_catalogo_distribuidores_creados' => array_values(\$detalleCatalogoDistribuidoresCreados)", $this->model);
        $this->assertStringNotContainsString('El catalogo operativo se completa por separado', $this->view);

        $importStart = strpos($this->model, 'public static function importarPresupuestoMensual');
        $transactionStart = strpos($this->model, '$db->beginTransaction();', $importStart);
        $catalogPersistence = strpos($this->model, 'self::asegurarSucursalDesdePresupuesto($db, [', $importStart);
        $commit = strpos($this->model, '$db->commit();', $catalogPersistence);
        $this->assertNotFalse($transactionStart);
        $this->assertNotFalse($catalogPersistence);
        $this->assertNotFalse($commit);
        $this->assertLessThan($catalogPersistence, $transactionStart);
        $this->assertLessThan($commit, $catalogPersistence);
    }

    public function testComparisonIdentifiesPermanentCatalogRecordsByNameAndId(): void
    {
        $this->assertStringContainsString('getRegistrosCatalogoExcelPorFks', $this->model);
        $this->assertStringContainsString("'catalogos_excel' => \$catalogosExcel", $this->model);
        $this->assertStringContainsString("'detalle_sucursales_creadas' => []", $this->model);
        $this->assertStringContainsString("'detalle_distribuidores_creados' => []", $this->model);
        $this->assertStringContainsString('atlasPresComparativoCatalogosBody', $this->view);
        $this->assertStringContainsString('renderCatalogosComparativoReajuste(datos)', $this->view);
        $this->assertStringContainsString('Registros permanentes de catálogo', $this->view);
        $this->assertStringContainsString('Se registrará al confirmar', $this->view);
        $this->assertStringContainsString('Ya está en catálogo', $this->view);
        $this->assertStringContainsString(
            'AtlasDAO::analizarReajustePresupuestoMensual($anio, $mes, $filas, $usuarioId)',
            $this->controller
        );
    }

    public function testExistingMonthRequiresOnlyItsCurrentBudgetBranches(): void
    {
        $this->assertStringContainsString(
            "\$sucursalesObligatorias = \$presupuestoId > 0\n                ? \$actualesPorFk\n                : \$esperadasPorFk;",
            $this->model
        );
        $this->assertStringContainsString(
            "\$sucursalesObligatorias = \$esRecarga\n                ? \$detallesAnteriores\n                : \$esperadasPorFk;",
            $this->model
        );
        $this->assertStringContainsString(
            "'sucursales_obligatorias' => count(\$sucursalesObligatorias)",
            $this->model
        );
        $this->assertStringContainsString(
            "'sucursales_esperadas' => count(\$sucursalesObligatorias)",
            $this->model
        );
    }

    public function testConcurrentChangesInvalidateTheReviewedComparison(): void
    {
        $this->assertStringContainsString('huellaPresupuestoMensual', $this->model);
        $this->assertStringContainsString('hash_equals($huellaAnalisisEsperada', $this->model);
        $this->assertStringContainsString("'status' => 409", $this->model);
    }

    public function testExistingMonthTemplateIsPrefilledWithoutChangingItsLayout(): void
    {
        $this->assertStringContainsString(
            'getSucursalesTemplatePresupuestoMensual($anio, $mes)',
            $this->controller
        );
        $this->assertStringContainsString(
            'public static function getSucursalesTemplatePresupuestoMensual',
            $this->model
        );
        $this->assertStringContainsString("\$row['meta_creditos'] ?? ''", $this->controller);
        $this->assertStringContainsString("\$row['meta_cash'] ?? ''", $this->controller);
        $this->assertStringContainsString("\$row['comisiona_a_partir_de'] ?? ''", $this->controller);
        $this->assertStringContainsString('$templateRows = [];', $this->model);
        $this->assertStringContainsString('return $templateRows;', $this->model);
    }

    public function testBudgetTemplateAndParserIncludeAdvisorEmployeeNumber(): void
    {
        $this->assertStringContainsString("'Numero empleado asesor'", $this->controller);
        $this->assertStringContainsString("'asesor_numero_empleado'", $this->controller);
        $this->assertStringContainsString("AS asesor_numero_empleado", $this->model);
    }

    public function testAdvisorEmployeeNumberIsPrimaryAndNameConflictsAreRejected(): void
    {
        $resolver = new ReflectionMethod(\Models\Atlas::class, 'resolverPersonaPresupuesto');
        $resolver->setAccessible(true);

        $rosibell = [
            'id' => 1277,
            'nombre' => 'ROSIBELL AGUIRRE CONTRERAS',
            'numero_empleado' => '999999981',
            '_firma_presupuesto' => 'aguirre|contreras|rosibell',
        ];
        $juan = [
            'id' => 2000,
            'nombre' => 'JUAN PEREZ LOPEZ',
            'numero_empleado' => '1000',
            '_firma_presupuesto' => 'juan|lopez|perez',
        ];
        $catalogo = [
            'por_firma' => [
                'aguirre|contreras|rosibell' => [$rosibell],
                'juan|lopez|perez' => [$juan],
            ],
            'por_numero_empleado' => [
                '999999981' => [$rosibell],
                '1000' => [$juan],
            ],
            'personas' => [$rosibell, $juan],
        ];

        $porNumero = $resolver->invoke(null, 'AGUIRRE CONTRERAS ROSIBEL', '999999981', $catalogo);
        $this->assertSame(1277, $porNumero['persona']['id'] ?? null);

        $conflicto = $resolver->invoke(null, 'JUAN PEREZ LOPEZ', '999999981', $catalogo);
        $this->assertNull($conflicto['persona']);
        $this->assertStringContainsString('personas distintas', $conflicto['falla']);

        $retrocompatible = $resolver->invoke(null, 'AGUIRRE CONTRERAS ROSIBEL', '', $catalogo);
        $this->assertSame(1277, $retrocompatible['persona']['id'] ?? null);
    }

    public function testAdvisorMatchingAllowsOnlyOneUnambiguousSingleCharacterCorrection(): void
    {
        $resolver = new ReflectionMethod(\Models\Atlas::class, 'resolverPersonasPresupuestoPorNombre');
        $resolver->setAccessible(true);

        $rosibell = [
            'id' => 1277,
            'nombre' => 'ROSIBELL AGUIRRE CONTRERAS',
            'numero_empleado' => '999999981',
            'user_name' => 'aguirrerose892',
            '_firma_presupuesto' => 'aguirre|contreras|rosibell',
        ];
        $catalogo = [
            'por_firma' => ['aguirre|contreras|rosibell' => [$rosibell]],
            'personas' => [$rosibell],
        ];

        $exacta = $resolver->invoke(null, 'AGUIRRE CONTRERAS ROSIBELL', $catalogo);
        $this->assertSame(1277, $exacta[0]['id'] ?? null);

        $corregida = $resolver->invoke(null, 'AGUIRRE CONTRERAS ROSIBEL', $catalogo);
        $this->assertSame(1277, $corregida[0]['id'] ?? null);

        $this->assertSame([], $resolver->invoke(null, 'GARCIA CONTRERAS ROSIBEL', $catalogo));
    }

    public function testAdvisorMatchingRejectsAmbiguousNearNames(): void
    {
        $resolver = new ReflectionMethod(\Models\Atlas::class, 'resolverPersonasPresupuestoPorNombre');
        $resolver->setAccessible(true);

        $catalogo = [
            'por_firma' => [],
            'personas' => [
                [
                    'id' => 1277,
                    'nombre' => 'ROSIBELL AGUIRRE CONTRERAS',
                    '_firma_presupuesto' => 'aguirre|contreras|rosibell',
                ],
                [
                    'id' => 2000,
                    'nombre' => 'ROSIBELA AGUIRRE CONTRERAS',
                    '_firma_presupuesto' => 'aguirre|contreras|rosibela',
                ],
            ],
        ];

        $coincidencias = $resolver->invoke(null, 'AGUIRRE CONTRERAS ROSIBEL', $catalogo);
        $this->assertCount(2, $coincidencias);
    }

    public function testAdvisorMatchingAllowsOneAdditionalTokenOnlyWhenAllExcelTokensMatch(): void
    {
        $resolver = new ReflectionMethod(\Models\Atlas::class, 'resolverPersonasPresupuestoPorNombre');
        $resolver->setAccessible(true);

        $julio = [
            'id' => 2275,
            'nombre' => 'JULIO ALFONSO GUTIERREZ SOSA',
            '_firma_presupuesto' => 'alfonso|gutierrez|julio|sosa',
        ];
        $catalogo = [
            'por_firma' => [],
            'personas' => [$julio],
        ];

        $coincidencias = $resolver->invoke(null, 'GUTIERREZ JULIO ALFONSO', $catalogo);
        $this->assertSame(2275, $coincidencias[0]['id'] ?? null);
        $this->assertSame([], $resolver->invoke(null, 'CASTILLO EDSON ISRAEL', $catalogo));

        $catalogo['personas'][] = [
            'id' => 3000,
            'nombre' => 'JULIO ALFONSO GUTIERREZ LOPEZ',
            '_firma_presupuesto' => 'alfonso|gutierrez|julio|lopez',
        ];
        $this->assertCount(2, $resolver->invoke(null, 'GUTIERREZ JULIO ALFONSO', $catalogo));
    }
}
