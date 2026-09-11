<style>
    /* Card con esquinas más redondeadas (igual que Estado de cuenta) */
    .documentacion-card.card {
        border-radius: 1rem;
    }
    .documentacion-card .card-body {
        border-radius: 0 0 1rem 1rem;
    }
    .doc-easter-icon{color:#94a3b8;font-size:0.9rem;cursor:pointer;opacity:0.85;transition:color .2s, transform .2s}
    .doc-easter-icon:hover{color:#696cff;transform:scale(1.1)}
    .doc-easter-wrap{position:fixed;inset:0;z-index:1048;pointer-events:none;overflow:hidden}
    .doc-easter-paper{position:absolute;bottom:-20px;width:8px;height:14px;background:linear-gradient(180deg,#fff 0%,#e0e7ff 100%);border-radius:1px;box-shadow:0 1px 3px rgba(0,0,0,0.15);pointer-events:none;opacity:0.9}
    @keyframes docEasterFloat{0%{opacity:0.9;transform:translateY(0) rotate(0deg)}100%{opacity:0;transform:translateY(-120vh) rotate(15deg)}}
    .doc-easter-toast{position:fixed;left:50%;top:50%;transform:translate(-50%,-50%);z-index:1050;background:linear-gradient(135deg,#1e3a8a 0%,#2563eb 50%,#3b82f6 100%);color:#fff;padding:22px 40px;border-radius:16px;font-size:1.15rem;font-weight:700;box-shadow:0 16px 48px rgba(37,99,235,0.45), 0 0 0 2px rgba(255,255,255,0.2);border:none;opacity:0;animation:docEasterIn .4s cubic-bezier(0.34,1.56,0.64,1) forwards;pointer-events:none;text-align:center}
    .doc-easter-toast .doc-easter-emoji{font-size:2rem;display:block;margin-bottom:6px;animation:docEasterBounce .5s ease-in-out infinite alternate}
    @keyframes docEasterBounce{0%{transform:translateY(0)}100%{transform:translateY(-4px)}}
    @keyframes docEasterIn{0%{opacity:0;transform:translate(-50%,-50%) scale(0.6)}100%{opacity:1;transform:translate(-50%,-50%) scale(1)}}
    @keyframes docEasterOut{0%{opacity:1;transform:translate(-50%,-50%) scale(1)}100%{opacity:0;transform:translate(-50%,-50%) scale(0.95)}}
</style>

<div class="container py-4">

    <!-- Título -->
    <div class="row mb-3">
        <div class="col-12">
            <h4 class="mb-0">Documentación Clientes Entrega <i id="docEasterTrigger" aria-hidden="true"></i></h4>
            <p class="text-muted small">Busca por nombre o por ID de crédito</p>
        </div>
    </div>

    <!-- Card principal -->
    <div class="card documentacion-card">

        <!-- Filtros -->
        <div class="row justify-content-between m-4">

            <div class="col-8">
                <label class="form-label">Filtro</label>
                <div class="input-group input-group-merge">

                    <div class="form-check form-check-inline me-3">
                        <input class="form-check-input" type="radio" name="modoBusqueda" id="modoID" value="id"
                            <?= (!isset($_POST['modoBusqueda']) || $_POST['modoBusqueda'] === 'id') ? 'checked' : '' ?>>
                        <label class="form-check-label" for="modoID">ID de crédito</label>
                    </div>

                    <div class="form-check form-check-inline" style="display: none">
                        <input class="form-check-input" type="radio" name="modoBusqueda" id="modoNombre" value="nombre"
                            <?= (isset($_POST['modoBusqueda']) && $_POST['modoBusqueda'] === 'nombre') ? 'checked' : '' ?>>
                        <label class="form-check-label" for="modoNombre">Nombre del cliente</label>
                    </div>

                </div>
            </div>

            <div class="col-4 d-flex align-items-end justify-content-end">
                <button id="btnResetFiltros" class="btn btn-outline-secondary me-2" type="button">Limpiar</button>
            </div>
        </div>

        <!-- FORMULARIO -->
        <div class="card-body">
            <form id="formBusqueda" method="GET" onsubmit="return false;" action="javascript:void(0);">

                <div class="row g-3 align-items-end">
                    <!-- Fila: ID de crédito y Tipo de documento alineados -->
                    <div class="col-12 col-md-6" id="divID">
                        <label for="idCredito" class="form-label">ID de crédito</label>
                        <div class="input-group input-group-merge">
                            <input type="number" class="form-control" id="idCredito" name="idCredito" value="" placeholder="Ej.: 12345">
                            <span class="input-group-text"><i class="fa fa-hashtag"></i></span>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="tipoDocumento" class="form-label">Tipo de documento</label>
                        <div class="input-group input-group-merge">
                            <select class="form-select" id="tipoDocumento" name="tipoDocumento">
                                <option value="">Selecciona un documento</option>
                                <option value="INE">INE</option>
                                <?php // Temporalmente oculto del selector; la consulta y lógica de FACTURA se conservan. ?>
                                <option value="CONTRATO">VALIDACIONES</option>
                                <option value="FAD_DOC">FAD_DOC</option>
                                <option value="EVIDENCIA">EVIDENCIA</option>
                            </select>
                            <span class="input-group-text"><i class="fa fa-file"></i></span>
                        </div>
                    </div>
                    <!-- Nombre (oculto por defecto) -->
                    <div class="col-12" id="divNombre" style="display: none;">
                        <label for="nombre" class="form-label">Nombre del Cliente</label>
                        <div class="input-group input-group-merge">
                            <input type="text" class="form-control" name="nombre" id="nombre" value="" placeholder="Nombre completo o parcial">
                            <span class="input-group-text"><i class="fa fa-user"></i></span>
                        </div>
                    </div>
                    <div class="col-12">
                        <button type="button" class="btn btn-outline-primary w-100" id="btnBuscar">Buscar</button>
                    </div>
                </div>

            </form>
        </div>



    </div>

    <!-- MODAL VISOR DE DOCUMENTOS (PDFs y otros) -->
    <div class="modal fade" id="modalDocumento" tabindex="-1" aria-hidden="true" style="overflow: hidden !important;">
        <div class="modal-dialog modal-fullscreen-lg-down modal-documento-visor" style="max-width: 85vw; width: 85vw; max-height: 85vh; overflow: hidden !important; overflow-x: hidden !important; overflow-y: hidden !important; margin: 7.5vh auto;">
            <div class="modal-content modal-documento-content" style="height: 85vh; max-height: 85vh; display: flex; flex-direction: column; overflow: hidden !important; overflow-x: hidden !important; overflow-y: hidden !important; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.3);">

                <!-- HEADER -->
                <div class="modal-header flex-shrink-0" style="background: linear-gradient(135deg, #4a5568 0%, #2d3748 100%); border-bottom: 1px solid rgba(255,255,255,0.1); border-radius: 12px 12px 0 0; padding: 1rem 1.25rem; position: relative; overflow: hidden !important; padding-top: max(1rem, env(safe-area-inset-top));">
                    <h5 class="modal-title text-white fw-semibold mb-0" style="font-size: 1.1rem;">
                        <i class="fa fa-file-pdf me-2"></i>Documento
                    </h5>
                    <button type="button" class="btn-close btn-close-custom" data-bs-dismiss="modal" aria-label="Cerrar" style="position: absolute; top: 50%; right: max(1.25rem, env(safe-area-inset-right)); transform: translateY(-50%); margin: 0; min-width: 44px; min-height: 44px;"></button>
                </div>

                <!-- BODY -->
                <div class="modal-body p-0 flex-grow-1" id="documentoModalBody" style="height: calc(85vh - 70px); max-height: calc(85vh - 70px); overflow: hidden !important; overflow-x: hidden !important; overflow-y: hidden !important; position: relative; min-height: 0;">
                    <!-- Overlay de marca de agua para TODO el modal de PDF -->
                    <div id="modalPdfWatermark" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; z-index: 5; overflow: hidden;"></div>
                    <!-- Contenedor para PDFs (PDF.js) -->
                    <div id="documentoPdfContainer" style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; width: 100%; height: 100%; display: none; overflow: auto; overflow-x: auto; overflow-y: auto; background-color: #4b5563;">
                        <div id="documentoWrapper" style="display: flex; align-items: center; justify-content: center; min-height: 100%; padding: 20px; position: relative;">
                            <div id="pdfViewerContainer" style="position: relative; display: inline-block; max-width: 100%; background: #6b7280;">
                                <canvas
                                    id="pdfCanvas"
                                    style="max-width: 100%; height: auto; display: block; box-shadow: 0 2px 8px rgba(0,0,0,0.3); user-select: none; -webkit-user-select: none; -moz-user-select: none; -ms-user-select: none; -webkit-user-drag: none; -khtml-user-drag: none; user-drag: none;"
                                    draggable="false"
                                    oncontextmenu="return false;">
                                </canvas>
                                <div class="watermark-overlay" id="pdfWatermark" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; z-index: 10;"></div>
                            </div>
                        </div>
                    </div>
                    <!-- Contenedor para imágenes -->
                    <div id="documentoImagenContainer" style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; width: 100%; height: 100%; display: none; overflow: auto; background-color: #f8f9fa;">
                        <div style="display: flex; align-items: center; justify-content: center; min-height: 100%; width: 100%; padding: 20px;">
                            <div class="watermark-container" style="position: relative; display: inline-block; max-width: 100%;">
                                <img
                                    id="imgDocumento"
                                    src=""
                                    alt="Documento"
                                    class="img-fluid"
                                    style="max-width: 100%; max-height: calc(95vh - 140px); width: auto; height: auto; object-fit: contain; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); cursor: default; display: block; margin: 0 auto; user-select: none; -webkit-user-select: none; -moz-user-select: none; -ms-user-select: none; -webkit-user-drag: none; -khtml-user-drag: none; user-drag: none;"
                                    draggable="false"
                                    oncontextmenu="return false;">
                                <div class="watermark-overlay" id="watermarkOverlayEvidencia" style="position:absolute;top:0;left:0;width:100%;height:100%;pointer-events:none;z-index:9999;overflow:visible;"></div>
                            </div>
                        </div>
                    </div>
                    <!-- Iframe legacy (mantener para compatibilidad) -->
                    <iframe
                            id="visorDocumento"
                            src=""
                            style="width:100%;height:100%;border:0;transform-origin: top left; display: none;"
                            loading="lazy">
                    </iframe>

                    <!-- Controles de navegación del PDF - Movidos fuera de documentoPdfContainer para que position:fixed funcione correctamente; safe-area para notch/home en móviles -->
                    <div id="pdfControls" class="pdf-controls-touch" style="position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%); background-color: rgba(0,0,0,0.7); padding: 10px 20px; border-radius: 25px; z-index: 1000; display: none; align-items: center; gap: 15px;">
                        <button id="pdfPrev" class="btn btn-sm btn-light" style="min-width: 44px; min-height: 44px;">
                            <i class="fa fa-chevron-left"></i>
                        </button>
                        <span id="pdfPageInfo" style="color: white; font-size: 0.9rem; min-width: 80px; text-align: center;">
                            <span id="pdfCurrentPage">1</span> / <span id="pdfTotalPages">1</span>
                        </span>
                        <button id="pdfNext" class="btn btn-sm btn-light" style="min-width: 44px; min-height: 44px;">
                            <i class="fa fa-chevron-right"></i>
                        </button>
                        <span id="pdfControlsZoomGroup" class="d-inline-flex align-items-center" style="gap: 10px;">
                        <div style="width: 1px; height: 20px; background-color: rgba(255,255,255,0.3);"></div>
                        <button id="pdfZoomOut" class="btn btn-sm btn-light" style="min-width: 44px; min-height: 44px;">
                            <i class="fa fa-search-minus"></i>
                        </button>
                        <span id="pdfZoomLevel" style="color: white; font-size: 0.9rem; min-width: 50px; text-align: center;">100%</span>
                        <button id="pdfZoomIn" class="btn btn-sm btn-light" style="min-width: 44px; min-height: 44px;">
                            <i class="fa fa-search-plus"></i>
                        </button>
                        </span>
                        <div style="width: 1px; height: 20px; background-color: rgba(255,255,255,0.3);" id="pdfVideosSep"></div>
                        <button id="pdfVideosBtn" class="btn btn-sm btn-info" style="min-width: 44px; min-height: 44px;" title="Ver videos / audio de esta página">
                            <i class="fa fa-video"></i>
                        </button>
                        <div style="width: 1px; height: 20px; background-color: rgba(255,255,255,0.3); display: none;" id="pdfDescargarFADSep"></div>
                        <button type="button" id="pdfDescargarFADBtn" class="btn btn-sm btn-success" style="min-width: 44px; min-height: 44px; display: none; align-items: center; justify-content: center;" title="Descargar documento">
                            <i class="fa fa-download"></i>
                        </button>
                    </div>
                </div>


            </div>
        </div>
    </div>

    <!-- Modal: Videos / audio extraídos del PDF -->
    <div class="modal fade" id="modalVideosPDF" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fa fa-video me-2"></i>Videos</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="modalVideosPDFBody">
                    <p class="text-muted">Cargando...</p>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL VISOR DE INE (Frente y Reverso) -->
    <div class="modal fade" id="modalINE" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">

                <!-- HEADER -->
                <div class="modal-header">
                    <h5 class="modal-title">INE - Identificación</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <!-- BODY -->
                <div class="modal-body" id="modalBodyINE" style="max-height:85vh; overflow-y: auto;">
                    <div class="row g-3 g-md-4">
                        <!-- FRENTE -->
                        <div class="col-12 col-md-6">
                            <div class="card h-100">
                                <div class="card-header text-center header-ine-frente">
                                    <h6 class="mb-0">
                                        <i class="fa fa-id-card me-2"></i>Frente
                                    </h6>
                                </div>
                                <div class="card-body p-2 d-flex align-items-center justify-content-center img-container-ine" style="background-color: #f8f9fa; position: relative;">
                                    <div class="watermark-container" style="position: relative; display: inline-block;">
                                        <img
                                            id="imgINEfrente"
                                            src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7"
                                            alt="INE Frente"
                                            class="img-fluid img-zoomable"
                                            style="max-width: 100%; max-height: 70vh; object-fit: contain; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); cursor: zoom-in; transition: transform 0.3s ease; touch-action: manipulation; display: block; margin: 0 auto; user-select: none; -webkit-user-select: none; -moz-user-select: none; -ms-user-select: none; -webkit-user-drag: none; -khtml-user-drag: none; user-drag: none;"
                                            draggable="false"
                                            oncontextmenu="return false;"
                                            onclick="abrirZoomINE(this.src, 'Frente')"
                                            onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'400\' height=\'300\'%3E%3Crect fill=\'%23ddd\' width=\'400\' height=\'300\'/%3E%3Ctext fill=\'%23999\' font-family=\'sans-serif\' font-size=\'18\' y=\'50%25\' x=\'50%25\' text-anchor=\'middle\'%3EImagen no disponible%3C/text%3E%3C/svg%3E';">
                                        <div class="watermark-overlay"></div>
                                    </div>
                                    <div class="position-absolute top-0 end-0 m-1 m-md-2">
                                        <span class="badge bg-info badge-zoom-hint">
                                            <i class="fa fa-search-plus me-1"></i><span class="d-none d-sm-inline">Click</span><span class="d-sm-none">Tap</span> para zoom
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- REVERSO -->
                        <div class="col-12 col-md-6">
                            <div class="card h-100">
                                <div class="card-header text-center header-ine-reverso">
                                    <h6 class="mb-0">
                                        <i class="fa fa-id-card me-2"></i>Reverso
                                    </h6>
                                </div>
                                <div class="card-body p-2 d-flex align-items-center justify-content-center img-container-ine" style="background-color: #f8f9fa; position: relative;">
                                    <div class="watermark-container" style="position: relative; display: inline-block;">
                                        <img
                                            id="imgINEreverso"
                                            src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7"
                                            alt="INE Reverso"
                                            class="img-fluid img-zoomable"
                                            style="max-width: 100%; max-height: 70vh; object-fit: contain; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); cursor: zoom-in; transition: transform 0.3s ease; touch-action: manipulation; display: block; margin: 0 auto; user-select: none; -webkit-user-select: none; -moz-user-select: none; -ms-user-select: none; -webkit-user-drag: none; -khtml-user-drag: none; user-drag: none;"
                                            draggable="false"
                                            oncontextmenu="return false;"
                                            onclick="abrirZoomINE(this.src, 'Reverso')"
                                            onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'400\' height=\'300\'%3E%3Crect fill=\'%23ddd\' width=\'400\' height=\'300\'/%3E%3Ctext fill=\'%23999\' font-family=\'sans-serif\' font-size=\'18\' y=\'50%25\' x=\'50%25\' text-anchor=\'middle\'%3EImagen no disponible%3C/text%3E%3C/svg%3E';">
                                        <div class="watermark-overlay"></div>
                                    </div>
                                    <div class="position-absolute top-0 end-0 m-1 m-md-2">
                                        <span class="badge bg-info badge-zoom-hint">
                                            <i class="fa fa-search-plus me-1"></i><span class="d-none d-sm-inline">Click</span><span class="d-sm-none">Tap</span> para zoom
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- FOOTER -->
                <div class="modal-footer ine-modal-footer">
                    <small class="text-muted ine-modal-hint">
                        <i class="fa fa-info-circle me-1"></i>
                        <span class="d-none d-sm-inline">Las imágenes se cargan directamente desde el servidor - Haz clic en las imágenes para ampliar</span>
                        <span class="d-sm-none">Toca las imágenes para ampliar</span>
                    </small>
                    <div class="ine-modal-actions">
                        <button type="button" id="btnDescargarINEFrente" class="btn btn-ine-download d-none" title="Descargar frente del documento">
                            <i class="fa fa-download" aria-hidden="true"></i><span>Frente</span>
                        </button>
                        <button type="button" id="btnDescargarINEReverso" class="btn btn-ine-download d-none" title="Descargar reverso del documento">
                            <i class="fa fa-download" aria-hidden="true"></i><span>Reverso</span>
                        </button>
                        <button type="button" class="btn btn-ine-close" data-bs-dismiss="modal">
                            <i class="fa fa-times" aria-hidden="true"></i><span>Cerrar</span>
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- MODAL ZOOM PARA IMÁGENES -->
    <div class="modal fade" id="modalZoomINE" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content bg-dark">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title text-white" id="tituloZoomINE">INE - Zoom</h5>
                    <div class="d-flex align-items-center gap-2">
                        <!-- Controles de zoom -->
                        <div class="btn-group" role="group">
                            <button type="button" id="btnZoomOutINE" class="btn btn-sm btn-outline-light" onclick="zoomOutINE()" title="Alejar">
                                <i class="fa fa-search-minus"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-light" onclick="resetZoomINE()" title="Restablecer">
                                <span id="zoomLevelINE">100%</span>
                            </button>
                            <button type="button" id="btnZoomInINE" class="btn btn-sm btn-outline-light" onclick="zoomInINE()" title="Acercar">
                                <i class="fa fa-search-plus"></i>
                            </button>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>
                <div class="modal-body p-0" id="zoomModalBody" style="min-height: calc(100vh - 120px); max-height: calc(100vh - 120px); background-color: rgba(0,0,0,0.9); position: relative; overflow: auto; cursor: grab;">
                    <div id="zoomWrapper" style="display: flex; align-items: center; justify-content: center; padding: 20px;">
                        <div class="watermark-container-zoom" id="zoomContainer" style="position: relative; display: inline-block;">
                            <img
                                id="imgZoomINE"
                                src=""
                                alt="INE Zoom"
                                class="img-fluid img-zoom-fullscreen"
                                style="max-width: 95vw; max-height: calc(100vh - 140px); width: auto; height: auto; object-fit: contain; cursor: grab; user-select: none; -webkit-user-select: none; -moz-user-select: none; -ms-user-select: none; -webkit-user-drag: none; -khtml-user-drag: none; user-drag: none; display: block;"
                                draggable="false"
                                oncontextmenu="return false;"
                                ontouchstart="handleZoomTouchStart(event)"
                                ontouchmove="handleZoomTouchMove(event)"
                                ontouchend="handleZoomTouchEnd(event)">
                            <div class="watermark-overlay-zoom"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-secondary flex-column flex-sm-row">
                    <small class="text-white-50 text-center text-sm-start mb-2 mb-sm-0">
                        <i class="fa fa-mouse-pointer me-1 d-none d-sm-inline"></i>
                        <i class="fa fa-hand-pointer me-1 d-sm-none"></i>
                        <span class="d-none d-sm-inline">Haz clic en la imagen o presiona ESC para cerrar</span>
                        <span class="d-sm-none">Toca la imagen para cerrar</span>
                    </small>
                    <button type="button" class="btn btn-light w-100 w-sm-auto" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL REGISTRAR DOCUMENTO CLIENTE -->
    <div class="modal fade" id="modalRegistrarDocumentoCliente" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Registrar documento</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <form id="formRegistrarDocumentoCliente" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">ID de crédito</label>
                                <input type="text" class="form-control" id="registroDocumentoId" name="idCredito" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tipo de documento</label>
                                <input type="text" class="form-control" id="registroDocumentoTipoTexto" readonly>
                                <input type="hidden" id="registroDocumentoTipo" name="tipoDocumento">
                            </div>

                            <!-- Archivo único para FACTURA, CONTRATO, FAD_DOC, EVIDENCIA -->
                            <div class="col-12" id="registroArchivoUnico">
                                <label class="form-label">Archivo</label>
                                <input class="form-control" type="file" id="registroDocumentoArchivo" name="archivo" accept=".pdf,.jpg,.jpeg,.png">
                                <small class="text-muted">Formatos permitidos: PDF, JPG, PNG. Max 10 MB.</small>
                            </div>

                            <!-- Archivos múltiples para INE (frente y reverso) -->
                            <div id="registroArchivosINE" style="display: none;">
                                <div class="col-12 mb-3">
                                    <label class="form-label">INE Frente</label>
                                    <input class="form-control" type="file" id="registroINEFrente" name="ineFrente" accept=".jpg,.jpeg,.png">
                                    <small class="text-muted">Formato: JPG, PNG. Max 10 MB.</small>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">INE Reverso</label>
                                    <input class="form-control" type="file" id="registroINEReverso" name="ineReverso" accept=".jpg,.jpeg,.png">
                                    <small class="text-muted">Formato: JPG, PNG. Max 10 MB.</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save me-1"></i>Registrar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <style>
        /* Modal documento: dvh y safe-area para móviles reales (iPhone, OnePlus, etc.) */
        @supports (height: 100dvh) {
            #modalDocumento.modal.show .modal-documento-visor {
                max-height: min(85vh, 85dvh) !important;
                margin: min(7.5vh, 7.5dvh) auto !important;
            }
            #modalDocumento.modal.show .modal-documento-content {
                height: min(85vh, 85dvh) !important;
                max-height: min(85vh, 85dvh) !important;
            }
            #modalDocumento #documentoModalBody {
                height: calc(min(85vh, 85dvh) - 70px) !important;
                max-height: calc(min(85vh, 85dvh) - 70px) !important;
            }
        }
        /* Botón de videos/audio: solo visible para FAD_DOC; oculto por defecto para el resto de documentos */
        #pdfControls #pdfVideosBtn,
        #pdfControls #pdfVideosSep {
            display: none !important;
        }
        #pdfControls #pdfVideosBtn.visible-solo-fad-doc {
            display: inline-block !important;
        }
        #pdfControls #pdfVideosSep.visible-solo-fad-doc {
            display: block !important;
        }
        /* Barra de controles PDF: base centrada con sombra; respetar safe-area */
        #pdfControls {
            bottom: max(20px, env(safe-area-inset-bottom)) !important;
            left: 50% !important;
            transform: translateX(-50%) !important;
            box-sizing: border-box !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            box-shadow: 0 4px 16px rgba(0,0,0,0.45) !important;
        }
        /* Escritorio: barra con ancho al contenido, centrada y con base (sombra) definida */
        @media (min-width: 992px) {
            #pdfControls {
                width: auto !important;
                max-width: calc(85vw - 20px) !important;
                min-width: 0 !important;
                justify-content: center !important;
            }
            #modalDocumento.show #pdfControls {
                width: auto !important;
                max-width: calc(85vw - 20px) !important;
            }
        }
        /* Tablet/móvil: barra a ancho completo, contenido alineado al inicio para scroll */
        @media (max-width: 991px) {
            #pdfControls {
                max-width: calc(100vw - 24px - env(safe-area-inset-left, 0px) - env(safe-area-inset-right, 0px)) !important;
                justify-content: flex-start !important;
            }
            #modalDocumento.show #pdfControls {
                width: calc(100vw - 20px - env(safe-area-inset-left, 0px) - env(safe-area-inset-right, 0px)) !important;
                max-width: calc(100vw - 20px - env(safe-area-inset-left, 0px) - env(safe-area-inset-right, 0px)) !important;
            }
        }
        /* Touch targets y scroll horizontal; padding izquierdo y derecho para que no se corten los botones */
        .pdf-controls-touch {
            overflow-x: auto !important;
            overflow-y: hidden !important;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
            -ms-overflow-style: none;
            padding-left: 12px !important;
            padding-right: 12px !important;
        }
        .pdf-controls-touch::-webkit-scrollbar {
            display: none;
        }
        .pdf-controls-touch button {
            min-width: 44px !important;
            min-height: 44px !important;
            flex-shrink: 0 !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
        }

        /* Estilos para desktop */
        .img-zoomable:hover {
            transform: scale(1.02);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2) !important;
        }

        /* Estilos responsive para contenedores de imágenes */
        .img-container-ine {
            min-height: 300px;
        }

        @media (min-width: 768px) {
            .img-container-ine {
                min-height: 400px;
            }
        }

        /* Badge responsive */
        .badge-zoom-hint {
            font-size: 0.65rem;
            padding: 0.35em 0.65em;
        }

        @media (min-width: 576px) {
            .badge-zoom-hint {
                font-size: 0.7rem;
                padding: 0.4em 0.7em;
            }
        }

        /* Modal zoom responsive */
        .img-zoom-fullscreen {
            -webkit-tap-highlight-color: transparent;
        }

        /* Asegurar que la imagen en zoom se muestre completa */
        #modalZoomINE .modal-body {
            overflow: auto !important;
        }

        #modalZoomINE .watermark-container-zoom {
            max-width: 100%;
            max-height: 100%;
            overflow: visible;
        }

        #modalZoomINE .watermark-container-zoom img {
            max-width: min(95vw, 100%);
            max-height: calc(100vh - 140px);
            object-fit: contain !important;
        }

        #modalZoomINE .watermark-container-zoom {
            transform-origin: center;
            transition: none;
        }

        /* Asegurar que el modal body permita scroll cuando hay zoom */
        #modalZoomINE .modal-body {
            overflow: auto !important;
        }

        /* Cursor para indicar que se puede arrastrar */
        #modalZoomINE .modal-body:active {
            cursor: grabbing !important;
        }

        /* Controles de zoom */
        #modalZoomINE .btn-group .btn {
            min-width: 45px;
        }

        #modalZoomINE .btn-group span {
            min-width: 50px;
            display: inline-block;
            font-size: 0.875rem;
        }

        /* Mejoras para móvil */
        @media (max-width: 767.98px) {
            #modalINE .modal-dialog {
                margin: 0.5rem;
            }

            #modalINE .modal-body {
                padding: 1rem;
                max-height: 80vh;
            }

            #modalINE .card-body {
                min-height: 250px !important;
            }

            #modalINE .card-header h6 {
                font-size: 0.85rem !important;
            }
        }

        /* INE: Frente y Reverso siempre visibles (fondo oscuro, texto claro) */
        #modalINE .ine-modal-footer {
            align-items: center;
            gap: 0.875rem;
            padding: 0.875rem 1.25rem;
            border-top: 1px solid #e5eaf0;
            background: #fbfcfe;
        }
        #modalINE .ine-modal-hint {
            flex: 1 1 260px;
            margin: 0;
            color: #66758a !important;
            line-height: 1.35;
        }
        #modalINE .ine-modal-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.5rem;
            flex: 0 0 auto;
        }
        #modalINE .btn-ine-download,
        #modalINE .btn-ine-close {
            min-height: 38px;
            padding: 0.45rem 0.85rem;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 600;
            line-height: 1.2;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            box-shadow: none;
            transition: background-color 160ms ease, border-color 160ms ease, color 160ms ease, transform 160ms ease;
        }
        #modalINE .btn-ine-download {
            min-width: 110px;
            color: #245d96;
            background-color: #f4f9ff;
            border: 1px solid #b9d4ed;
        }
        #modalINE .btn-ine-download:hover,
        #modalINE .btn-ine-download:focus-visible {
            color: #ffffff;
            background-color: #245d96;
            border-color: #245d96;
            transform: translateY(-1px);
        }
        #modalINE .btn-ine-close {
            min-width: 96px;
            color: #805d23;
            background-color: #ffffff;
            border: 1px solid #d8b169;
        }
        #modalINE .btn-ine-close:hover,
        #modalINE .btn-ine-close:focus-visible {
            color: #ffffff;
            background-color: #bd8730;
            border-color: #bd8730;
            transform: translateY(-1px);
        }
        #modalINE .btn-ine-download:focus-visible,
        #modalINE .btn-ine-close:focus-visible {
            outline: 3px solid rgba(37, 99, 157, 0.22);
            outline-offset: 2px;
        }
        @media (max-width: 767.98px) {
            #modalINE .ine-modal-footer {
                align-items: stretch;
                padding: 0.75rem;
            }
            #modalINE .ine-modal-hint {
                text-align: center;
            }
            #modalINE .ine-modal-actions {
                width: 100%;
            }
            #modalINE .btn-ine-download,
            #modalINE .btn-ine-close {
                flex: 1 1 0;
                min-width: 0;
            }
        }
        #modalINE .header-ine-frente {
            background-color: #2c3e50 !important;
            color: #ffffff !important;
        }
        #modalINE .header-ine-frente h6,
        #modalINE .header-ine-frente .fa {
            color: #ffffff !important;
            font-weight: 600;
            font-size: 0.95rem;
        }
        #modalINE .header-ine-reverso {
            background-color: #34495e !important;
            color: #ffffff !important;
        }
        #modalINE .header-ine-reverso h6,
        #modalINE .header-ine-reverso .fa {
            color: #ffffff !important;
            font-weight: 600;
            font-size: 0.95rem;
        }

        /* Modal zoom INE: header oscuro y botones/X siempre visibles */
        #modalZoomINE .modal-header {
            background-color: #1a1d21 !important;
            border-color: rgba(255,255,255,0.15) !important;
        }
        #modalZoomINE .modal-title {
            color: #ffffff !important;
        }
        #modalZoomINE .btn-group .btn-outline-light,
        #modalZoomINE .btn-group .btn {
            color: #f0f0f0 !important;
            border-color: rgba(255,255,255,0.5) !important;
            background-color: rgba(255,255,255,0.08) !important;
        }
        #modalZoomINE .btn-group .btn-outline-light:hover {
            color: #fff !important;
            background-color: rgba(255,255,255,0.2) !important;
            border-color: #fff !important;
        }
        #modalZoomINE .btn-group .btn-outline-light:disabled,
        #modalZoomINE .btn-group .btn:disabled {
            opacity: 0.5 !important;
            cursor: not-allowed !important;
            background-color: rgba(255,255,255,0.04) !important;
            border-color: rgba(255,255,255,0.25) !important;
            color: rgba(255,255,255,0.6) !important;
        }
        #modalZoomINE .btn-close,
        #modalZoomINE .btn-close-white {
            filter: invert(1) grayscale(100%) brightness(200%);
            opacity: 0.9;
        }
        #modalZoomINE .btn-close:hover {
            opacity: 1;
        }

        /* Mejoras para móvil (reabrir media query) */
        @media (max-width: 767.98px) {
            #modalZoomINE .modal-header,
            #modalZoomINE .modal-footer {
                padding: 0.75rem;
            }

            #modalZoomINE .modal-title {
                font-size: 1rem;
            }

            #modalZoomINE .modal-body {
                padding: 1rem !important;
            }

            #modalZoomINE .watermark-container-zoom img {
                max-width: 95vw !important;
                max-height: calc(100vh - 160px) !important;
            }
        }

        /* Optimización para pantallas muy pequeñas */
        @media (max-width: 575.98px) {
            #modalINE .modal-body {
                padding: 0.75rem;
            }

            .badge-zoom-hint {
                font-size: 0.6rem;
                padding: 0.3em 0.5em;
            }
        }

        /* Móvil: barra solo del ancho del contenido (no se extiende a la derecha) y todos los botones del mismo tamaño */
        @media (max-width: 768px) {
            #pdfControls,
            #modalDocumento.show #pdfControls {
                padding: 8px 12px !important;
                gap: 6px !important;
                bottom: max(10px, env(safe-area-inset-bottom)) !important;
                left: 50% !important;
                right: auto !important;
                transform: translateX(-50%) !important;
                width: max-content !important;
                max-width: calc(100vw - 20px - env(safe-area-inset-left, 0px) - env(safe-area-inset-right, 0px)) !important;
                margin: 0 !important;
                flex-wrap: nowrap !important;
                min-width: 0 !important;
                box-sizing: border-box !important;
                box-shadow: none !important;
            }

            #pdfControls button {
                min-width: 36px !important;
                min-height: 36px !important;
                padding: 6px !important;
                font-size: 0.85rem !important;
            }

            #pdfControls span {
                font-size: 0.75rem !important;
                min-width: auto !important;
                padding: 0 2px !important;
                flex-shrink: 0 !important;
            }

            #pdfPageInfo {
                min-width: 48px !important;
            }

            #pdfZoomLevel {
                min-width: 28px !important;
            }

            #pdfControls > div {
                width: 0.5px !important;
                height: 14px !important;
                flex-shrink: 0 !important;
            }
        }

        /* Pantallas muy estrechas: mismo tamaño de botones, barra compacta */
        @media (max-width: 380px) {
            #pdfControls {
                padding: 6px 10px !important;
                gap: 4px !important;
            }
            #pdfControls button {
                min-width: 32px !important;
                min-height: 32px !important;
                padding: 4px !important;
            }
            #pdfPageInfo {
                min-width: 40px !important;
            }
            #pdfZoomLevel {
                min-width: 24px !important;
            }
        }

        /* Overlay para ocultar el botón del visor de Google en PDFs */
        #pdfOverlay {
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 60px;
            background-color: #f8f9fa;
            z-index: 1000;
            pointer-events: auto;
            cursor: default;
        }

        /* Asegurar que el wrapper del PDF tenga posición relativa */
        #documentoPdfContainer #documentoWrapper {
            position: relative;
        }

        /* Cuando el modal de documento está abierto, asegurar que el overlay esté visible */
        #modalDocumento.show #pdfOverlay {
            display: block !important;
        }

        /* Eliminar COMPLETAMENTE el scroll del modal para Facturación */
        #modalDocumento {
            overflow: hidden !important;
        }

        #modalDocumento .modal-dialog {
            overflow: hidden !important;
            max-height: 85vh !important;
            overflow-x: hidden !important;
            overflow-y: hidden !important;
        }

        #modalDocumento .modal-content {
            overflow: hidden !important;
            max-height: 85vh !important;
            overflow-x: hidden !important;
            overflow-y: hidden !important;
        }

        #modalDocumento .modal-header {
            overflow: hidden !important;
            overflow-x: hidden !important;
            overflow-y: hidden !important;
        }

        #modalDocumento .modal-body {
            overflow: hidden !important;
            overflow-x: hidden !important;
            overflow-y: hidden !important;
        }

        /* Asegurar que el body del modal no tenga scroll */
        #modalDocumento.modal.show ~ * {
            overflow: hidden;
        }

        /* Cuando el modal está abierto, prevenir scroll en el body */
        body.modal-open {
            overflow: hidden !important;
            padding-right: 0 !important;
            position: fixed !important;
            width: 100% !important;
        }

        /* Prevenir scroll en html también */
        html.modal-open {
            overflow: hidden !important;
            padding-right: 0 !important;
        }

        /* Prevenir scroll en el backdrop de Bootstrap */
        .modal-backdrop {
            overflow: hidden !important;
        }

        /* Asegurar que NO haya scroll en NINGÚN elemento del modal */
        #modalDocumento * {
            overflow-x: hidden !important;
            overflow-y: hidden !important;
        }

        /* EXCEPCIÓN: Solo el embedContainer puede tener scroll */
        #modalDocumento #visorPdfEmbed {
            overflow: auto !important;
            overflow-x: auto !important;
            overflow-y: auto !important;
        }

        /* Estilo mejorado para el botón de cerrar (modo oscuro / header oscuro) */
        #modalDocumento .btn-close-custom {
            filter: brightness(0) invert(1) !important;
            opacity: 1 !important;
            background-color: rgba(255,255,255,0.15) !important;
            background-image: none !important;
            border-radius: 50% !important;
            width: 38px !important;
            height: 38px !important;
            padding: 0 !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            transition: all 0.3s ease !important;
            box-shadow: 0 2px 10px rgba(0,0,0,0.25) !important;
            border: 2px solid rgba(255,255,255,0.4) !important;
            position: absolute !important;
            top: 50% !important;
            right: 1.25rem !important;
            transform: translateY(-50%) !important;
            z-index: 10 !important;
            margin: 0 !important;
        }

        #modalDocumento .btn-close-custom::before {
            content: '×' !important;
            font-size: 30px !important;
            line-height: 1 !important;
            font-weight: 300 !important;
            color: white !important;
            position: absolute !important;
            top: 50% !important;
            left: 50% !important;
            transform: translate(-50%, -50%) !important;
            z-index: 1 !important;
        }

        #modalDocumento .btn-close-custom:hover {
            background-color: rgba(255,255,255,0.3) !important;
            transform: translateY(-50%) scale(1.1) rotate(90deg) !important;
            box-shadow: 0 4px 20px rgba(0,0,0,0.4) !important;
            border-color: rgba(255,255,255,0.8) !important;
        }

        #modalDocumento .btn-close-custom:hover::before {
            transform: translate(-50%, -50%) rotate(-90deg) !important;
        }

        #modalDocumento .btn-close-custom:active {
            transform: translateY(-50%) scale(1.05) rotate(90deg) !important;
            box-shadow: 0 2px 10px rgba(0,0,0,0.3) !important;
        }

        /* Modo claro: el header puede verse claro por estilos globales, la X debe ser oscura y visible */
        body:not(.dark-mode) #modalDocumento .modal-header {
            background: linear-gradient(135deg, #4a5568 0%, #2d3748 100%) !important;
            border-bottom: 1px solid rgba(255,255,255,0.1) !important;
        }
        body:not(.dark-mode) #modalDocumento .btn-close-custom::before {
            color: #ffffff !important;
        }

        /* Dark mode: modal con fondo gris; canvas del PDF con fondo blanco para que las letras no se vean transparentes */
        body.dark-mode #modalDocumento {
            color-scheme: light;
        }
        body.dark-mode #modalDocumento .modal-dialog,
        body.dark-mode #modalDocumento .modal-content {
            background: #1e293b !important;
            backdrop-filter: none !important;
            -webkit-backdrop-filter: none !important;
            border: 1px solid #334155 !important;
        }
        body.dark-mode #modalDocumento .modal-header {
            background: #334155 !important;
            border-bottom: 1px solid #334155 !important;
            color: #ffffff !important;
        }
        body.dark-mode #modalDocumento .modal-title {
            color: #ffffff !important;
        }
        body.dark-mode #modalDocumento #documentoModalBody {
            background: #334155 !important;
            color: #e2e8f0 !important;
            opacity: 1 !important;
        }
        body.dark-mode #modalDocumento #documentoPdfContainer {
            background-color: #334155 !important;
            opacity: 1 !important;
        }
        body.dark-mode #modalDocumento #pdfViewerContainer {
            background: #475569 !important;
            opacity: 1 !important;
        }
        /* Canvas del PDF: fondo blanco y sin filtros para que el documento no se vea lavado/transparente */
        body.dark-mode #modalDocumento #pdfCanvas,
        body.dark-mode #modalDocumento canvas {
            background: #ffffff !important;
            opacity: 1 !important;
            filter: none !important;
        }
        body.dark-mode #modalDocumento .btn-close-custom {
            filter: brightness(0) invert(1) !important;
        }
        body.dark-mode #modalDocumento .btn-close-custom::before {
            color: #ffffff !important;
        }
        body.dark-mode #modalDocumento #pdfControls {
            background-color: rgba(30, 41, 59, 0.95) !important;
            color: #ffffff !important;
            border: 1px solid #475569 !important;
        }
        body.dark-mode #modalDocumento #pdfControls .btn-light {
            background-color: #64748b !important;
            color: #f1f5f9 !important;
            border-color: #475569 !important;
        }
        body.dark-mode #modalDocumento #pdfPageInfo,
        body.dark-mode #modalDocumento #pdfZoomLevel {
            color: #f1f5f9 !important;
        }

        /* ===== MARCA DE AGUA "SIN VALOR" REPETIDA COMO REFERENCIA ===== */
        .watermark-container {
            position: relative;
            display: inline-block;
        }

        .watermark-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 10;
            overflow: visible;
        }

        /* Asegurar que el overlay de PDF.js sea visible */
        #pdfWatermark {
            z-index: 10 !important;
            overflow: visible !important;
            visibility: visible !important;
            opacity: 1 !important;
            /* Permitir que las marcas de agua se extiendan fuera del área si es necesario */
            clip-path: none !important;
        }

        /* Mejorar legibilidad del texto del documento (solo el canvas, no la marca de agua) */
        #pdfCanvas {
            filter: contrast(1.15) brightness(1.02);
        }
        /* Fondo medio gris tirando a oscuro para el visor del documento */
        #documentoPdfContainer {
            background-color: #4b5563 !important;
        }
        #pdfViewerContainer {
            background: #6b7280 !important;
        }

        /* Overlay de EVIDENCIA (imagen): forzar visibilidad y que las capas se vean */
        #watermarkOverlayEvidencia,
        #watermarkOverlayEvidencia .watermark-layer {
            visibility: visible !important;
            opacity: 1 !important;
            display: block !important;
            pointer-events: none !important;
        }
        #watermarkOverlayEvidencia { z-index: 9999 !important; overflow: visible !important; }
        #watermarkOverlayEvidencia .watermark-layer { z-index: 10000 !important; }

        /* Para el overlay del PDF, usar overflow hidden para evitar scrolls propios y agregar franjas rojas */
        #watermarkOverlayPdf {
            overflow: hidden !important;
            background-image:
                repeating-linear-gradient(
                    -45deg,
                    transparent,
                    transparent 120px,
                    rgba(220, 20, 20, 0.08) 120px,
                    rgba(220, 20, 20, 0.08) 240px
                );
        }

        /* Capas de marca de agua creadas por JavaScript */
        .watermark-layer {
            position: absolute;
            font-weight: bold;
            color: rgba(220, 20, 20, 0.75);
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.4);
            transform: rotate(-45deg);
            transform-origin: center;
            white-space: nowrap;
            letter-spacing: 0.4em;
            z-index: 11;
            pointer-events: none;
        }

        /* Patrón de fondo sutil */
        .watermark-overlay::before {
            display: none; /* Desactivado, usamos JavaScript */
        }

        .watermark-overlay::after {
            display: none; /* Desactivado, usamos JavaScript */
        }

        /* Marca de agua para zoom - más grande y repetida */
        .watermark-container-zoom {
            position: relative;
            display: inline-block;
        }

        .watermark-overlay-zoom {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 10;
            overflow: hidden;
        }

        /* Zoom también usa JavaScript para las capas */
        .watermark-overlay-zoom::before {
            display: none; /* Desactivado, usamos JavaScript */
        }

        .watermark-overlay-zoom::after {
            display: none; /* Desactivado, usamos JavaScript */
        }

        /* Agregar más capas usando elementos adicionales vía JavaScript si es necesario */
        .watermark-overlay {
            background-image:
                repeating-linear-gradient(
                    -45deg,
                    transparent,
                    transparent 120px,
                    rgba(220, 20, 20, 0.06) 120px,
                    rgba(220, 20, 20, 0.06) 240px
                );
        }

        .watermark-overlay-zoom {
            background-image:
                repeating-linear-gradient(
                    -45deg,
                    transparent,
                    transparent 180px,
                    rgba(220, 20, 20, 0.06) 180px,
                    rgba(220, 20, 20, 0.06) 360px
                );
        }

        /* Para el overlay del PDF, mantener las franjas rojas y evitar scrolls */
        #watermarkOverlayPdf {
            overflow: hidden !important;
            background-image:
                repeating-linear-gradient(
                    -45deg,
                    transparent,
                    transparent 120px,
                    rgba(220, 20, 20, 0.08) 120px,
                    rgba(220, 20, 20, 0.08) 240px
                );
        }

        /* Responsive para marca de agua */
        @media (max-width: 767.98px) {
            .watermark-layer {
                font-size: 1.5rem !important;
                letter-spacing: 0.3em !important;
            }
        }

        @media (max-width: 575.98px) {
            .watermark-layer {
                font-size: 1.2rem !important;
                letter-spacing: 0.25em !important;
            }
        }
    </style>

    <script>
        let touchStartY = 0;
        let touchEndY = 0;

        // Función para crear múltiples capas de marca de agua
        function crearMarcasAgua() {
            const overlays = document.querySelectorAll('.watermark-overlay, .watermark-overlay-zoom');
            // Diagnóstico EVIDENCIA: ver en consola (F12) por qué no salen las marcas
            try {
                const docImgContainer = document.getElementById('documentoImagenContainer');
                const modalTitulo = document.querySelector('#modalDocumento .modal-title');
                const tituloTexto = modalTitulo ? modalTitulo.textContent.trim() : '';
                const puedeSerEvidencia = (tituloTexto === 'EVIDENCIA' || tituloTexto.includes('EVIDENCIA')) || (docImgContainer && docImgContainer.style.display !== 'none');
                if (puedeSerEvidencia && typeof console !== 'undefined') {
                    console.log('[Marca agua EVIDENCIA] crearMarcasAgua() llamado. Título modal:', tituloTexto, '| documentoImagenContainer visible:', !!(docImgContainer && docImgContainer.style.display !== 'none'), '| Total overlays:', overlays.length);
                }
            } catch (e) {}

            overlays.forEach(overlay => {

                // VERIFICACIÓN ESPECIAL: Detectar si es tipo de documento (ya no se usa para EVIDENCIA)
               const modalDocumento = document.getElementById('modalDocumento');
               const estaEnModalDocumento = modalDocumento && modalDocumento.contains(overlay);
               let esEVIDENCIALegacy = false; // Variable legacy - ya no se usa

               if (estaEnModalDocumento) {
                const modalTitle = document.querySelector('#modalDocumento .modal-title');
                const tituloTexto = modalTitle ? modalTitle.textContent.trim() : '';
                // EVIDENCIA ya no se maneja como imagen, siempre usa PDF.js como FACTURA
                esEVIDENCIALegacy = false;
               }

                // VERIFICACIÓN ESPECIAL PARA INE: Si el overlay está dentro del modal de INE, NO aplicar marcas "SIN VALOR" de PDF
                const modalINE = document.getElementById('modalINE');
                const modalZoomINE = document.getElementById('modalZoomINE');
                const estaEnModalINE = (modalINE && modalINE.contains(overlay)) || (modalZoomINE && modalZoomINE.contains(overlay));

                // Si está en el modal de INE, este overlay es para imágenes de INE, NO para PDF
                // Las imágenes de INE tienen sus propias marcas de agua (la lógica original)
                if (estaEnModalINE && overlay.id === 'pdfWatermark') {
                    return; // Salir inmediatamente, no procesar este overlay
                }

                // INE (imagen): no dibujar hasta que la foto real tenga píxeles (evita src vacío → URL de la página y spam en consola)
                if (estaEnModalINE && overlay.classList.contains('watermark-overlay')) {
                    const ineImg = overlay.closest('.watermark-container')?.querySelector('img');
                    if (!ineImg || ineImg.naturalWidth < 2 || ineImg.naturalHeight < 2) {
                        return;
                    }
                }

                // Limpiar elementos anteriores si existen
                const existingLayers = overlay.querySelectorAll('.watermark-layer');
                existingLayers.forEach(layer => layer.remove());

                // Obtener dimensiones reales del overlay
                const overlayRect = overlay.getBoundingClientRect();
                const isZoom = overlay.classList.contains('watermark-overlay-zoom');

                // Determinar si es un PDF en iframe ANTES de calcular dimensiones
                const isPdfOverlay = overlay.id === 'watermarkOverlayPdf';

                // Obtener el contenedor asociado
                let container = overlay.closest('.watermark-container, .watermark-container-zoom');

                // Si el overlay es pdfWatermark, buscar el canvas directamente
                let canvas = null;
                let img = null;
                let iframe = null;

                // Evitar conflicto: si el overlay está en documentoImagenContainer (imagen JPG), no usar nada del visor PDF
                const overlayEnDocumentoImagen = overlay.closest('#documentoImagenContainer');

                if (overlay.id === 'pdfWatermark') {
                    // Para el overlay de PDF.js, buscar el canvas directamente
                    canvas = document.getElementById('pdfCanvas');
                    // Buscar el contenedor del canvas
                    if (canvas && !container) {
                        container = canvas.closest('#pdfViewerContainer') || canvas.parentElement;
                    }
                } else {
                    // Para otros overlays, usar la lógica normal
                    img = container ? container.querySelector('img') : null;
                    // Si es el overlay de EVIDENCIA (imagen en documentoImagenContainer), NO usar pdfCanvas del modal PDF
                    if (overlayEnDocumentoImagen) {
                        canvas = null;
                        iframe = null;
                        if (!container) container = overlay.closest('.watermark-container');
                        if (!img) img = document.getElementById('imgDocumento');
                    } else {
                        canvas = container ? (container.querySelector('canvas') || document.getElementById('pdfCanvas')) : null;
                        iframe = container ? container.querySelector('iframe') : null;
                    }

                    // Si no se encontró contenedor pero hay un overlay de imagen, buscar la imagen directamente
                    if (!container && !img && overlay.classList.contains('watermark-overlay')) {
                        const imgDoc = document.getElementById('imgDocumento');
                        if (imgDoc) {
                            img = imgDoc;
                            container = img.closest('.watermark-container');
                        }
                    }
                }

                // Detectar si es un canvas de PDF.js - FACTURA/FAD_DOC/VALIDACIONES/EVIDENCIA todos usan pdfDocFactura
                // IMPORTANTE: Declarar ANTES de usarlo
                const isPdfJsCanvas = canvas && canvas.id === 'pdfCanvas' && overlay.id === 'pdfWatermark';

                // VERIFICACIÓN TEMPRANA: Si es overlay de PDF.js, verificar ANTES de procesar si es INE
                if (isPdfJsCanvas) {
                    // Verificar si está en el modal de INE (INE usa imágenes, no PDF.js)
                    const modalINE = document.getElementById('modalINE');
                    const modalZoomINE = document.getElementById('modalZoomINE');
                    const estaEnModalINE = (modalINE && modalINE.contains(overlay)) || (modalZoomINE && modalZoomINE.contains(overlay));

                    if (estaEnModalINE) {
                        return; // Salir inmediatamente
                    }

                    // Verificar si es INE (EVIDENCIA ahora usa pdfDocFactura como FACTURA)
                    const esINE = typeof pdfDoc !== 'undefined' && pdfDoc !== null && (typeof pdfDocFactura === 'undefined' || pdfDocFactura === null);

                    // Verificar el título del modal
                    const modalTitle = document.querySelector('#modalDocumento .modal-title');
                    const tituloTexto = modalTitle ? modalTitle.textContent.trim() : '';
                    const esINETitulo = esINE && (tituloTexto.includes('INE') || tituloTexto === 'INE');

                    // Verificar si tiene el atributo que indica marcas "SIN VALOR"
                    const requiereMarcasSINVALOR = overlay.getAttribute('data-marcas-sin-valor') === 'true';

                    // Si es INE y NO requiere marcas "SIN VALOR", saltar completamente
                    if (esINETitulo && !requiereMarcasSINVALOR) {
                        return; // Salir inmediatamente, no procesar este overlay
                    }

                    // Si NO es FACTURA/FAD_DOC/VALIDACIONES/EVIDENCIA (no tiene pdfDocFactura), saltar
                    const esDocumentoConMarcasSINVALOR = typeof pdfDocFactura !== 'undefined' && pdfDocFactura !== null;
                    if (!esDocumentoConMarcasSINVALOR && !requiereMarcasSINVALOR) {
                        return; // Salir inmediatamente
                    }
                }

                // Si es overlay de PDF.js canvas (FACTURA, FAD_DOC, VALIDACIONES, EVIDENCIA), buscar el contenedor del canvas
                if (isPdfJsCanvas && !container) {
                    const pdfViewerContainer = document.getElementById('pdfViewerContainer');
                    if (pdfViewerContainer) {
                        container = pdfViewerContainer;
                    }
                }

                // Si es overlay de PDF y no tiene contenedor cercano, buscar el embedContainer
                if (isPdfOverlay && !container) {
                    const embedContainer = document.getElementById('visorPdfEmbed');
                    if (embedContainer) {
                        container = embedContainer;
                    }
                }

                if (!container && !isPdfOverlay && !isPdfJsCanvas) {
                    if (typeof console !== 'undefined' && overlay.closest('#documentoImagenContainer')) {
                        console.warn('[Marca agua EVIDENCIA] Overlay descartado: sin container (no es PDF).');
                    }
                    return;
                }

                const isIframePdf = iframe || isPdfOverlay || isPdfJsCanvas;

                // Si hay un iframe o es overlay de PDF, usar las dimensiones REALES del overlay
                let width, height;
                if (isIframePdf) {
                    // CRÍTICO: Para PDFs con zoom, usar las dimensiones REALES del overlay, no del contenedor padre
                    // Esto asegura que la marca de agua se mantenga alineada cuando hay zoom
                    if (isPdfJsCanvas) {
                        // Para canvas de PDF.js (FACTURA), usar las dimensiones del canvas directamente
                        width = canvas.width || parseFloat(overlay.style.width) || overlayRect.width;
                        height = canvas.height || parseFloat(overlay.style.height) || overlayRect.height;
                    } else if (isPdfOverlay) {
                        // Usar las dimensiones reales del overlay (que ya tiene el tamaño correcto con zoom)
                        width = overlayRect.width || overlay.offsetWidth || overlay.clientWidth;
                        height = overlayRect.height || overlay.offsetHeight || overlay.clientHeight;

                        // Si el overlay tiene estilos inline con width/height en px, usarlos
                        const overlayWidth = overlay.style.width;
                        const overlayHeight = overlay.style.height;
                        if (overlayWidth && overlayWidth.includes('px')) {
                            width = parseFloat(overlayWidth);
                        }
                        if (overlayHeight && overlayHeight.includes('px')) {
                            height = parseFloat(overlayHeight);
                        }
                    } else {
                        // Para otros casos, usar las dimensiones del contenedor padre
                        const embedContainer = document.getElementById('visorPdfEmbed');
                        if (embedContainer) {
                            const embedRect = embedContainer.getBoundingClientRect();
                            width = embedRect.width || embedContainer.clientWidth || embedContainer.offsetWidth || overlayRect.width;
                            height = embedRect.height || embedContainer.clientHeight || embedContainer.offsetHeight || overlayRect.height;
                        } else {
                            // Si no se encuentra el contenedor padre, usar el contenedor del modal
                            const modalBody = document.getElementById('documentoModalBody');
                            if (modalBody) {
                                const modalRect = modalBody.getBoundingClientRect();
                                width = modalRect.width || modalBody.clientWidth || modalBody.offsetWidth || overlayRect.width;
                                height = modalRect.height || modalBody.clientHeight || modalBody.offsetHeight || overlayRect.height;
                            } else {
                                width = overlayRect.width || window.innerWidth;
                                height = overlayRect.height || window.innerHeight;
                            }
                        }
                    }
                } else if (img) {
                    // LÓGICA PARA IMÁGENES - Usar getBoundingClientRect para dimensiones precisas
                    const imgRect = img.getBoundingClientRect();
                    width = imgRect.width || img.offsetWidth || img.naturalWidth || overlayRect.width;
                    height = imgRect.height || img.offsetHeight || img.naturalHeight || overlayRect.height;
                    // Fallback para EVIDENCIA/INE cuando la imagen aún no tiene layout (getBoundingClientRect = 0)
                    if ((width === 0 || height === 0) && img.naturalWidth > 0 && img.naturalHeight > 0) {
                        width = width || img.naturalWidth;
                        height = height || img.naturalHeight;
                    }
                    // EVIDENCIA en documentoImagenContainer: si sigue en 0, usar overlay o contenedor
                    if (overlayEnDocumentoImagen && (width === 0 || height === 0) && container) {
                        const cr = container.getBoundingClientRect();
                        if (cr.width > 0 && cr.height > 0) { width = width || cr.width; height = height || cr.height; }
                    }
                } else if (canvas) {
                    // Para canvas de PDF.js (FACTURA), usar las dimensiones reales del canvas
                    if (isPdfJsCanvas) {
                        width = canvas.width || canvas.offsetWidth || overlayRect.width;
                        height = canvas.height || canvas.offsetHeight || overlayRect.height;
                    } else {
                        // LÓGICA ORIGINAL PARA OTROS CANVAS
                        width = canvas.width || canvas.offsetWidth || overlayRect.width;
                        height = canvas.height || canvas.offsetHeight || overlayRect.height;
                    }
                } else {
                    // LÓGICA ORIGINAL - NO TOCAR
                    width = overlayRect.width;
                    height = overlayRect.height;
                }

                if (width === 0 || height === 0) {
                    const modalDoc = document.getElementById('modalDocumento');
                    const modalDocVisible = modalDoc && modalDoc.classList.contains('show');
                    if (typeof console !== 'undefined' && modalDocVisible && overlay.closest('#documentoImagenContainer')) {
                        console.warn('[Marca agua EVIDENCIA] Overlay descartado: dimensiones 0. width=', width, 'height=', height, 'img=', img ? { naturalWidth: img.naturalWidth, naturalHeight: img.naturalHeight, src: (img.src || '').substring(0, 80) } : 'sin img');
                    }
                    return;
                }


                // Calcular número de capas según el tamaño
                const effectiveWidth = width;
                const effectiveHeight = height;

                // LÓGICA ORIGINAL PARA IMÁGENES - NO TOCAR
                const spacing = isZoom ? 110 : 80;
                const fontSize = isZoom ? '3.2rem' : '2rem';
                const numLayers = Math.ceil(effectiveHeight / spacing) + 3;

                // Para iframes y overlay del PDF, usar las dimensiones REALES del overlay cuando hay zoom
                if (isIframePdf) {
                    // Si es el overlay del PDF (watermarkOverlayPdf), usar sus dimensiones reales
                    if (isPdfOverlay) {
                        // El overlay ya tiene el tamaño correcto en píxeles (scaledWidth x scaledHeight)
                        // No mover el overlay, está en el lugar correcto dentro del watermarkContainer
                        // Solo asegurar que las capas de marca de agua usen las dimensiones correctas
                        // Las dimensiones width y height ya fueron calculadas arriba usando el tamaño real del overlay
                    } else {
                        // Para otros casos, usar el contenedor padre
                        const embedContainer = document.getElementById('visorPdfEmbed');
                        if (embedContainer) {
                            // Asegurar que el overlay esté en el contenedor correcto
                            if (overlay.parentElement !== embedContainer) {
                                embedContainer.appendChild(overlay);
                            }
                            // Asegurar dimensiones completas y posición absoluta
                            overlay.style.position = 'absolute';
                            overlay.style.top = '0';
                            overlay.style.left = '0';
                            overlay.style.right = '0';
                            overlay.style.bottom = '0';
                            overlay.style.width = '100%';
                            overlay.style.height = '100%';
                            overlay.style.zIndex = '10';
                            overlay.style.pointerEvents = 'none';
                            overlay.style.overflow = 'visible';
                        } else {
                            // Si no se encuentra el contenedor, usar el contenedor del modal
                            const modalBody = document.getElementById('documentoModalBody');
                            if (modalBody && overlay.parentElement !== modalBody) {
                                modalBody.appendChild(overlay);
                            }
                        }
                    }
                } else {
                    // LÓGICA PARA IMÁGENES Y CANVAS
                    const esOverlayEvidencia = overlay.id === 'watermarkOverlayEvidencia' || overlay.closest('#documentoImagenContainer');
                    const esOverlayINEModal = overlay.closest('#modalINE') && !overlay.closest('#modalZoomINE');
                    if (img && container && !isZoom && !esOverlayEvidencia && !esOverlayINEModal) {
                        container.style.width = width + 'px';
                        container.style.height = height + 'px';
                        container.style.display = 'inline-block';
                        container.style.maxWidth = '100%';
                        container.style.maxHeight = '100%';
                    }
                    if (esOverlayEvidencia || esOverlayINEModal) {
                        overlay.style.width = '100%';
                        overlay.style.height = '100%';
                        overlay.style.right = '0';
                        overlay.style.bottom = '0';
                    } else {
                        overlay.style.width = width + 'px';
                        overlay.style.height = height + 'px';
                    }
                    overlay.style.position = 'absolute';
                    overlay.style.top = '0';
                    overlay.style.left = '0';
                    overlay.style.zIndex = '10';
                    overlay.style.pointerEvents = 'none';
                    overlay.style.overflow = esOverlayEvidencia ? 'visible' : 'hidden';
                }

                // Para canvas de PDF.js, asegurar que el overlay esté correctamente posicionado
                if (isPdfJsCanvas && canvas) {
                    overlay.style.width = width + 'px';
                    overlay.style.height = height + 'px';
                    overlay.style.position = 'absolute';
                    overlay.style.top = '0';
                    overlay.style.left = '0';
                    overlay.style.zIndex = '10';
                    overlay.style.pointerEvents = 'none';
                    overlay.style.overflow = 'visible';
                    overlay.style.visibility = 'visible';
                    overlay.style.opacity = '1';
                    overlay.style.display = 'block';
                    // Permitir que las marcas de agua se extiendan fuera del área si es necesario
                    overlay.style.clipPath = 'none';
                    overlay.style.clip = 'auto';
                }

                if (isIframePdf) {
                    // MARCAS DE AGUA "SIN VALOR" COMENTADAS - NO SE APLICAN A NINGÚN PDF
                    // Las marcas de agua "SIN VALOR" para FACTURA, FAD_DOC y VALIDACIONES están deshabilitadas
                    return; // Salir sin crear marcas de agua

                    /* CÓDIGO COMENTADO - MARCAS DE AGUA "SIN VALOR" PARA PDFs
                    // IMPORTANTE: Solo aplicar marcas de agua "SIN VALOR" para FACTURA, FAD_DOC y VALIDACIONES
                    // INE tiene sus propias marcas de agua y NO debe usar estas
                    // EVIDENCIA puede usar marcas de PDFs

                    // Si es canvas de PDF.js, ya se verificó arriba, pero verificar de nuevo por seguridad
                    if (isPdfJsCanvas) {
                        const esINEoEVIDENCIA = typeof pdfDoc !== 'undefined' && pdfDoc !== null && (typeof pdfDocFactura === 'undefined' || pdfDocFactura === null);

                        // Verificar si es INE específicamente (EVIDENCIA puede usar marcas de PDFs)
                        const modalTitle = document.querySelector('#modalDocumento .modal-title');
                        const tituloTexto = modalTitle ? modalTitle.textContent.trim() : '';
                        const esINE = esINEoEVIDENCIA && (tituloTexto.includes('INE') || tituloTexto === 'INE');

                        const requiereMarcasSINVALOR = overlay.getAttribute('data-marcas-sin-valor') === 'true';

                        // Solo saltar si es INE (NO EVIDENCIA) y NO requiere marcas "SIN VALOR"
                        // EVIDENCIA puede usar marcas de PDFs
                        if (esINE && !requiereMarcasSINVALOR) {
                            return;
                        }

                        const esDocumentoConMarcasSINVALOR = typeof pdfDocFactura !== 'undefined' && pdfDocFactura !== null;
                        if (!esDocumentoConMarcasSINVALOR && !requiereMarcasSINVALOR) {
                            return;
                        }
                    }

                    // LÓGICA PARA PDFs - Patrón diagonal ordenado como en la imagen de referencia
                    // Asegurar que tenemos dimensiones válidas
                    // Si es el overlay del PDF con zoom, usar las dimensiones reales que ya fueron calculadas
                    if (width === 0 || height === 0) {
                        // Si las dimensiones son 0, intentar obtenerlas del overlay directamente
                        if (isPdfJsCanvas && canvas) {
                            // Para canvas de PDF.js, usar las dimensiones del canvas
                            width = canvas.width || parseFloat(overlay.style.width) || 1200;
                            height = canvas.height || parseFloat(overlay.style.height) || 800;
                        } else if (isPdfOverlay) {
                            const overlayStyle = window.getComputedStyle(overlay);
                            const overlayWidth = parseFloat(overlayStyle.width) || parseFloat(overlay.style.width) || overlayRect.width;
                            const overlayHeight = parseFloat(overlayStyle.height) || parseFloat(overlay.style.height) || overlayRect.height;
                            if (overlayWidth > 0) width = overlayWidth;
                            if (overlayHeight > 0) height = overlayHeight;
                        }
                        // Si aún son 0, usar valores por defecto
                        if (width === 0 || height === 0) {
                            width = width || 1200;
                            height = height || 800;
                        }
                    }


                    // Configuración para patrón ordenado y bien espaciado
                    const fontSizeForIframe = '2.5rem'; // Tamaño de fuente apropiado
                    const layerSpacing = 120; // Espaciado vertical más amplio para orden
                    const textSpacing = 150; // Espaciado horizontal entre repeticiones

                    // Calcular número de filas y columnas para cubrir TODO el área
                    // Asegurar cobertura completa del documento
                    const numRows = Math.ceil((height * 1.2) / layerSpacing) + 1; // Filas suficientes para cubrir todo el alto
                    const numCols = Math.ceil((width * 1.6) / textSpacing) + 5; // Columnas suficientes para cubrir todo el ancho


                    // Crear patrón diagonal ordenado que cubra TODO el documento
                    // Cada capa representa una línea diagonal
                    // Empezar desde -4 para cubrir mejor la parte superior y moverlas más arriba
                    for (let row = -4; row < numRows; row++) {
                        const layer = document.createElement('div');
                        layer.className = 'watermark-layer';

                        // Calcular posición vertical - empezar mucho más arriba
                        // Usar un offset negativo más grande para que empiecen desde arriba del documento
                        // Ajustar para que funcione bien con zoom también
                        const topOffset = layerSpacing * 2.5; // Offset más grande para empezar más arriba
                        const topPos = (row * layerSpacing) - topOffset;

                        // Calcular posición horizontal inicial (desplazada para crear diagonal)
                        // Ajustar para que cubra desde la izquierda hasta la derecha
                        // Usar un offset negativo moderado para que empiece a la izquierda pero sea visible
                        // Para documentos más anchos, necesitamos un offset más pequeño
                        const leftOffset = (row * (textSpacing * 0.5)) - Math.min(width * 0.2, 200);

                        // Crear texto con suficientes repeticiones para cubrir todo el ancho y extenderse más
                        const repetitions = numCols + 6; // Suficientes repeticiones para cubrir toda la anchura
                        const textContent = 'SIN VALOR '.repeat(repetitions);

                        // Calcular ancho necesario para el texto - extender para cubrir todo y más
                        // Asegurar que el ancho sea suficiente para cubrir desde leftOffset hasta width + margen
                        const minWidth = width - leftOffset + (width * 0.3); // Ancho mínimo para cubrir todo
                        const layerWidth = Math.max(repetitions * textSpacing * 1.2, minWidth);

                        layer.textContent = textContent;
                        layer.style.cssText = `
                            position: absolute;
                            font-size: ${fontSizeForIframe};
                            font-weight: bold;
                            color: rgba(220, 20, 20, 0.6) !important;
                            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.4);
                            transform: rotate(-45deg);
                            transform-origin: center;
                            white-space: nowrap;
                            letter-spacing: 0.5em;
                            z-index: 11 !important;
                            top: ${topPos}px;
                            left: ${leftOffset}px;
                            width: ${layerWidth}px;
                            text-align: center;
                            pointer-events: none;
                            user-select: none;
                            line-height: 1.2;
                            opacity: 1 !important;
                            visibility: visible !important;
                            display: block !important;
                        `;
                        overlay.appendChild(layer);
                    }
                    */ // FIN DEL CÓDIGO COMENTADO
                } else {
                    // ========== SOLO MARCAS DE AGUA PARA IMÁGENES (INE y EVIDENCIA) ==========
                    // No mezclar con documentos PDF (FACTURA, VALIDACIONES, FAD_DOC) — esos tienen su propia lógica/retorno arriba.

                    // VERIFICACIÓN: Si el overlay es pdfWatermark (visor PDF.js), NO aplicar marcas de imagen
                    if (overlay.id === 'pdfWatermark') {
                        return;
                    }

                    const modalDocumento = document.getElementById('modalDocumento');
                    const modalINE = document.getElementById('modalINE');
                    const modalZoomINE = document.getElementById('modalZoomINE');
                    const estaEnModalDocumento = modalDocumento && modalDocumento.contains(overlay);
                    const estaEnModalINE = (modalINE && modalINE.contains(overlay)) || (modalZoomINE && modalZoomINE.contains(overlay));

                    // Solo aplicar marcas de imagen a INE o EVIDENCIA. Si estamos en modal de documento y es FACTURA/FAD_DOC/VALIDACIONES, salir.
                    if (estaEnModalDocumento && !estaEnModalINE) {
                        const modalTitle = document.querySelector('#modalDocumento .modal-title');
                        const tituloTexto = modalTitle ? modalTitle.textContent.trim() : '';
                        const esDocPdf = tituloTexto === 'FACTURA' || tituloTexto === 'VALIDACIONES' || tituloTexto === 'FAD_DOC' || tituloTexto.includes('FACTURA') || tituloTexto.includes('VALIDACIONES') || tituloTexto.includes('FAD_DOC');
                        if (esDocPdf) {
                            if (typeof console !== 'undefined' && (tituloTexto === 'EVIDENCIA' || tituloTexto.includes('EVIDENCIA'))) {
                                console.warn('[Marca agua EVIDENCIA] No aplicado: modal tratado como PDF (esDocPdf=true). ¿EVIDENCIA se muestra como PDF en lugar de imagen?');
                            }
                            return; // No tocar marcas de documentos PDF
                        }
                    }

                    let esEVIDENCIA = false;
                    if (estaEnModalDocumento) {
                        const modalTitle = document.querySelector('#modalDocumento .modal-title');
                        const tituloTexto = modalTitle ? modalTitle.textContent.trim() : '';
                        esEVIDENCIA = tituloTexto === 'EVIDENCIA' || tituloTexto.includes('EVIDENCIA');
                    }

                    // VERIFICACIÓN IMPORTANTE: Solo aplicar marcas de agua a overlays dentro de contenedores de imagen
                    if (!container) {
                        // Si no se encuentra el contenedor, intentar buscarlo de diferentes maneras
                        container = overlay.closest('.watermark-container');

                        // Legacy: EVIDENCIA ahora usa PDF.js, este código se mantiene por compatibilidad
                        if (!container && esEVIDENCIA) {
                            const imgDoc = document.getElementById('imgDocumento');
                            if (imgDoc) {
                                img = imgDoc;
                                container = img.closest('.watermark-container');

                                // Si imgDocumento existe pero no tiene contenedor, CREAR el contenedor
                                if (imgDoc && !container) {

                                    // Buscar el contenedor padre de la imagen
                                    const imgContainer = imgDoc.parentElement;
                                    if (imgContainer) {
                                        // Agregar la clase watermark-container al padre
                                        imgContainer.classList.add('watermark-container');
                                        container = imgContainer;

                                        // Asegurar que el contenedor tenga posición relativa
                                        container.style.position = 'relative';
                                        container.style.display = 'inline-block';

                                    }
                                } else if (container) {
                                }
                            }
                        }

                        // Intentar desde parentElement si aún no hay contenedor
                        if (!container && overlay.parentElement) {
                            container = overlay.parentElement.closest('.watermark-container');
                            if (container) {
                            }
                        }

                        // SOLO salir si NO es EVIDENCIA y NO hay contenedor
                        // Para EVIDENCIA, continuar incluso sin contenedor formal
                        if (!container && !esEVIDENCIA) {
                            if (typeof console !== 'undefined' && overlay.closest('#documentoImagenContainer')) {
                                console.warn('[Marca agua EVIDENCIA] Overlay descartado: sin container y esEVIDENCIA=false (¿título del modal no es EVIDENCIA?).');
                            }
                            return;
                        }

                        // Para EVIDENCIA sin contenedor, usar el padre del overlay
                        if (!container && esEVIDENCIA) {
                            const imgDoc = document.getElementById('imgDocumento');
                            if (imgDoc && imgDoc.parentElement) {
                                container = imgDoc.parentElement;
                            }
                        }
                    }

                    // Asegurar que tenemos la imagen (especialmente para EVIDENCIA)
                    if (!img && container) {
                        img = container.querySelector('img');
                    }
                    if (!img && esEVIDENCIA) {
                        img = document.getElementById('imgDocumento');
                    }

                    // Verificar que el overlay esté visible y tenga dimensiones antes de crear marcas
                    const overlayStyle = window.getComputedStyle(overlay);
                    const overlayVisible = overlayStyle.display !== 'none' && overlayStyle.visibility !== 'hidden' && overlayStyle.opacity !== '0';


                    if (!overlayVisible) {
                        overlay.style.display = 'block';
                        overlay.style.visibility = 'visible';
                        overlay.style.opacity = '1';
                    }

                    if (typeof console !== 'undefined' && (esEVIDENCIA || overlay.closest('#documentoImagenContainer'))) {
                        console.log('[Marca agua EVIDENCIA] Dibujando marcas. container=', !!container, 'img=', !!img, 'effectiveWidth=', effectiveWidth, 'effectiveHeight=', effectiveHeight);
                    }

                    // Crear marcas de agua "SIN VALOR" solo dentro del cuadro de la imagen (INE y EVIDENCIA)
                    // INE: centrar el patrón sobre la credencial (ajuste vertical si el patrón se ve bajo en el recuadro)
                    const winW = typeof window !== 'undefined' ? window.innerWidth : 1200;
                    const escalaMarca = winW < 480 ? 0.65 : (winW < 768 ? 0.8 : (winW < 1200 ? 0.9 : 1));
                    const esVertical = effectiveHeight > effectiveWidth;
                    const densidadZoom = isZoom ? 0.72 : 1;
                    const layerSpacing = Math.round((esVertical ? 46 : 62) * escalaMarca * densidadZoom);
                    const textSpacing = Math.round((esVertical ? 72 : 95) * escalaMarca * densidadZoom);
                    const fontSizeImg = ((esVertical ? 1.6 : 1.9) * escalaMarca).toFixed(2) + 'rem';
                    const multAlto = esVertical ? 2.8 : 1.5;
                    const multAncho = esVertical ? 2 : 1.5;
                    const numRows = Math.ceil((effectiveHeight * multAlto) / layerSpacing) + (esVertical ? 28 : 10);
                    const numCols = Math.ceil((effectiveWidth * multAncho) / textSpacing) + (esVertical ? 14 : 8);
                    const colorAgua = 'rgba(220, 20, 20, 0.55)';
                    const textShadow = '1px 1px 3px rgba(0, 0, 0, 0.4)';
                    const topOffsetExtraZoom = (isZoom && estaEnModalINE) ? (esVertical ? 2.75 : 2.1) : null;
                    const topOffsetExtra = layerSpacing * (topOffsetExtraZoom !== null ? topOffsetExtraZoom : (estaEnModalINE ? (esVertical ? 3.05 : 2.35) : (esVertical ? 2.8 : 2.2)));
                    const desplazarArribaBase = estaEnModalINE ? (esVertical ? 64 : 48) : (esVertical ? 50 : 38);
                    const desplazarArriba = Math.round((isZoom && estaEnModalINE ? (esVertical ? 34 : 26) : desplazarArribaBase) * escalaMarca);
                    const rowStart = (isZoom && estaEnModalINE) ? (esVertical ? -54 : -26) : (esVertical ? -36 : -12);
                    const rowEnd = (isZoom && estaEnModalINE) ? (numRows + (esVertical ? 82 : 40)) : (numRows + (esVertical ? 28 : 10));
                    const extraIzqZoom = (isZoom && estaEnModalINE) ? 170 : 0;
                    const desplazamientoDiagonal = (isZoom && estaEnModalINE) ? Math.round(170 * escalaMarca) : 0;

                    for (let row = rowStart; row < rowEnd; row++) {
                        const layer = document.createElement('div');
                        layer.className = 'watermark-layer';
                        const repsExtra = estaEnModalINE ? (esVertical ? 16 : 10) : (esVertical ? 12 : 4);
                        const repetitions = numCols + repsExtra + (isZoom && estaEnModalINE ? 6 : 0);
                        layer.textContent = 'SIN VALOR '.repeat(repetitions);
                        let topPos = (row * layerSpacing) - topOffsetExtra - desplazarArriba;
                        let leftOffset = (row * (textSpacing * 0.5)) - (esVertical ? Math.min(effectiveWidth * 0.28, 240 * escalaMarca) : Math.min(effectiveWidth * 0.2, 200 * escalaMarca));
                        if (extraIzqZoom) leftOffset -= extraIzqZoom;
                        if (desplazamientoDiagonal) {
                            topPos += desplazamientoDiagonal;
                            leftOffset -= desplazamientoDiagonal;
                        }
                        let minWidth = effectiveWidth - leftOffset + (esVertical ? effectiveHeight * 0.55 : effectiveWidth * 0.4);
                        if (extraIzqZoom) minWidth += extraIzqZoom;
                        const layerWidth = Math.max(repetitions * textSpacing * 1.2, minWidth);

                        layer.style.cssText = `
                            position: absolute;
                            font-size: ${fontSizeImg};
                            font-weight: bold;
                            color: ${colorAgua} !important;
                            text-shadow: ${textShadow};
                            transform: rotate(-45deg);
                            transform-origin: center;
                            white-space: nowrap;
                            letter-spacing: 0.35em;
                            z-index: 11 !important;
                            top: ${topPos}px;
                            left: ${leftOffset}px;
                            width: ${layerWidth}px;
                            text-align: center;
                            pointer-events: none;
                            user-select: none;
                            line-height: 1.2;
                            opacity: 1 !important;
                            visibility: visible !important;
                            display: block !important;
                        `;
                        overlay.appendChild(layer);
                    }
                }
            });

            aplicarMarcasAguaEVIDENCIA();
        }

        // EVIDENCIA (imagen): misma lógica de marcas que los PDF (crearMarcasAguaModalPDF)
        function aplicarMarcasAguaEVIDENCIA(retryCount) {
            retryCount = retryCount || 0;
            const maxRetry = 6;
            try {
                const tituloEl = document.querySelector('#modalDocumento .modal-title');
                const titulo = tituloEl ? tituloEl.textContent.trim() : '';
                const esEvidencia = titulo === 'EVIDENCIA' || titulo.includes('EVIDENCIA');
                if (!esEvidencia) return;
                const imgContainer = document.getElementById('documentoImagenContainer');
                if (!imgContainer) return;
                const style = window.getComputedStyle(imgContainer);
                const visible = style.display !== 'none' && style.visibility !== 'hidden' && (style.opacity !== '0' || !style.opacity);
                if (!visible) return;
                const overlayEv = document.getElementById('watermarkOverlayEvidencia') || imgContainer.querySelector('.watermark-overlay');
                const imgEv = document.getElementById('imgDocumento');
                if (!overlayEv) {
                    if (typeof console !== 'undefined') console.warn('[Marca agua EVIDENCIA] No se encontró overlay (watermarkOverlayEvidencia)');
                    return;
                }

                let w = 0, h = 0;
                if (imgEv) {
                    const r = imgEv.getBoundingClientRect();
                    w = r.width || imgEv.naturalWidth || imgEv.offsetWidth || 0;
                    h = r.height || imgEv.naturalHeight || imgEv.offsetHeight || 0;
                    if ((w === 0 || h === 0) && imgEv.naturalWidth > 0 && imgEv.naturalHeight > 0) {
                        w = w || imgEv.naturalWidth;
                        h = h || imgEv.naturalHeight;
                    }
                }
                if ((w === 0 || h === 0) && imgContainer) {
                    const cr = imgContainer.getBoundingClientRect();
                    if (cr.width > 0 && cr.height > 0) { w = w || cr.width; h = h || cr.height; }
                }
                if (w <= 0 || h <= 0) {
                    w = w || 800;
                    h = h || 600;
                }
                if (w <= 0 || h <= 0) {
                    if (retryCount < maxRetry) setTimeout(function() { aplicarMarcasAguaEVIDENCIA(retryCount + 1); }, 200 + retryCount * 150);
                    return;
                }
                if (typeof console !== 'undefined') console.log('[Marca agua EVIDENCIA] aplicarMarcasAguaEVIDENCIA ejecutando. w=' + w + ' h=' + h + ' overlay=' + (overlayEv ? 'ok' : 'no'));

                // NO forzar tamaño del contenedor: dejar que la imagen lo defina (evita que la foto se achique cada vez que se abre)
                const cont = overlayEv.closest('.watermark-container') || overlayEv.parentElement;
                if (cont) {
                    cont.style.position = 'relative';
                    cont.style.display = 'inline-block';
                    cont.style.width = '';
                    cont.style.height = '';
                    cont.style.maxWidth = '100%';
                }
                overlayEv.style.cssText = 'position:absolute;top:0;left:0;right:0;bottom:0;width:100%;height:100%;z-index:10;pointer-events:none;overflow:visible !important;display:block !important;visibility:visible !important;opacity:1 !important;';

                overlayEv.querySelectorAll('.watermark-layer').forEach(l => l.remove());

                const esMovil = window.innerWidth <= 768;
                const fontSize = esMovil ? '1.5rem' : '2.5rem';
                const layerSpacing = esMovil ? 80 : 120;
                const textSpacing = esMovil ? 100 : 150;
                const numRows = Math.ceil((h * 1.45) / layerSpacing) + 8;
                const numCols = Math.ceil((w * 1.6) / textSpacing) + 5;
                let layersAdded = 0;
                const topOffset = esMovil ? layerSpacing * 0.5 : layerSpacing * 2;
                for (let row = -10; row < numRows; row++) {
                    const layer = document.createElement('div');
                    layer.className = 'watermark-layer';
                    const topPos = (row * layerSpacing) - topOffset;
                    const leftOffset = (row * (textSpacing * 0.5)) - Math.min(w * 0.25, 220);
                    const repetitions = numCols + 10;
                    const textContent = 'SIN VALOR '.repeat(repetitions);
                    const minWidth = w - leftOffset + (w * 0.45);
                    const layerWidth = Math.max(repetitions * textSpacing * 1.2, minWidth);

                    layer.textContent = textContent;
                    layer.style.cssText = 'position:absolute;font-size:' + fontSize + ';font-weight:bold;color:rgba(220,20,20,0.6) !important;text-shadow:1px 1px 3px rgba(0,0,0,0.4);transform:rotate(-45deg);transform-origin:center;white-space:nowrap;letter-spacing:0.5em;z-index:10000 !important;top:' + topPos + 'px;left:' + leftOffset + 'px;width:' + layerWidth + 'px;text-align:center;pointer-events:none;user-select:none;line-height:1.2;opacity:1 !important;visibility:visible !important;display:block !important;';
                    overlayEv.appendChild(layer);
                    layersAdded++;
                }
                if (typeof console !== 'undefined' && layersAdded > 0) console.log('[Marca agua EVIDENCIA] Dibujadas ' + layersAdded + ' capas en overlay. w=' + w + ' h=' + h);
            } catch (e) {
                if (typeof console !== 'undefined') console.warn('[Marca agua EVIDENCIA]', e);
                if (retryCount < maxRetry) setTimeout(function() { aplicarMarcasAguaEVIDENCIA(retryCount + 1); }, 300);
            }
        }

        // Si el usuario tiene permiso "Control completo FAD_DOC" y el documento abierto es FAD_DOC: sin marcas, descarga y control completo
        function esFAD_DOCConPermisoControl() {
            return typeof window.tienePermisoControlFAD_DOC !== 'undefined' && window.tienePermisoControlFAD_DOC && typeof window.tipoDocumentoActual !== 'undefined' && window.tipoDocumentoActual === 'FAD_DOC';
        }
        /** Documentación: modal de documento abierto como EVIDENCIA (por tipo o título). */
        function esModalDocumentoEvidencia() {
            var tipo = (typeof window.tipoDocumentoActual !== 'undefined' && window.tipoDocumentoActual)
                ? String(window.tipoDocumentoActual).toUpperCase() : '';
            var tituloEl = document.querySelector('#modalDocumento .modal-title');
            var titulo = tituloEl ? tituloEl.textContent.replace(/\s+/g, ' ').trim().toUpperCase() : '';
            return tipo === 'EVIDENCIA' || titulo === 'EVIDENCIA' || titulo.indexOf('EVIDENCIA') !== -1;
        }

        /**
         * Evidencia es siempre un solo archivo en Documentación: mostrar 1/1 y ocultar flechas de página.
         * Factura, FAD_DOC, Validaciones conservan paginación real.
         */
        function actualizarControlesPaginacionPdfEvidencia() {
            var btnPrev = document.getElementById('pdfPrev');
            var btnNext = document.getElementById('pdfNext');
            var cur = document.getElementById('pdfCurrentPage');
            var tot = document.getElementById('pdfTotalPages');
            if (!cur || !tot) return;
            if (esModalDocumentoEvidencia()) {
                if (btnPrev) {
                    btnPrev.style.display = 'none';
                    btnPrev.setAttribute('aria-hidden', 'true');
                }
                if (btnNext) {
                    btnNext.style.display = 'none';
                    btnNext.setAttribute('aria-hidden', 'true');
                }
                cur.textContent = '1';
                tot.textContent = '1';
            } else {
                if (btnPrev) {
                    btnPrev.style.display = '';
                    btnPrev.removeAttribute('aria-hidden');
                }
                if (btnNext) {
                    btnNext.style.display = '';
                    btnNext.removeAttribute('aria-hidden');
                }
                if (typeof pdfDocFactura !== 'undefined' && pdfDocFactura && typeof pdfDocFactura.numPages === 'number') {
                    tot.textContent = String(pdfDocFactura.numPages);
                }
                if (typeof pageNumFactura !== 'undefined') {
                    cur.textContent = String(pageNumFactura);
                }
            }
        }

        /** Oculta solo los controles de zoom del visor PDF cuando el documento es EVIDENCIA (Documentación). */
        function actualizarVisibilidadZoomPdfControlesEvidencia() {
            var grp = document.getElementById('pdfControlsZoomGroup');
            if (!grp) return;
            var tipo = (typeof window.tipoDocumentoActual !== 'undefined' && window.tipoDocumentoActual)
                ? String(window.tipoDocumentoActual).toUpperCase() : '';
            var tituloEl = document.querySelector('#modalDocumento .modal-title');
            var titulo = tituloEl ? tituloEl.textContent.replace(/\s+/g, ' ').trim().toUpperCase() : '';
            var esEvidencia = tipo === 'EVIDENCIA' || titulo === 'EVIDENCIA' || titulo.indexOf('EVIDENCIA') !== -1;
            if (esEvidencia) {
                grp.classList.remove('d-inline-flex');
                grp.classList.add('d-none');
                grp.style.setProperty('display', 'none', 'important');
            } else {
                grp.classList.remove('d-none');
                grp.classList.add('d-inline-flex');
                grp.style.removeProperty('display');
            }
            if (typeof actualizarControlesPaginacionPdfEvidencia === 'function') {
                actualizarControlesPaginacionPdfEvidencia();
            }
        }

        // false = botón "Ver videos" solo habilitado en páginas con medios; true = siempre habilitado
        var SIEMPRE_HABILITAR_BOTON_VIDEOS = false;
        function actualizarBotonVideosMedia() {
            const btn = document.getElementById('pdfVideosBtn');
            const sep = document.getElementById('pdfVideosSep');
            if (!btn || !sep) return;
            // Solo mostrar el botón de videos/audio para FAD_DOC; ocultar para FACTURA, CONTRATO, EVIDENCIA, INE, etc.
            const esFAD = typeof window.tipoDocumentoActual !== 'undefined' && window.tipoDocumentoActual === 'FAD_DOC';
            btn.classList.remove('visible-solo-fad-doc');
            sep.classList.remove('visible-solo-fad-doc');
            if (!esFAD) return;
            btn.classList.add('visible-solo-fad-doc');
            sep.classList.add('visible-solo-fad-doc');
            const paginas = window.paginasConMediaFAD_DOC;
            const paginaActual = typeof pageNumFactura !== 'undefined' ? pageNumFactura : 1;
            const tieneVideosEnPagina = Array.isArray(paginas) && paginas.indexOf(paginaActual) !== -1;
            btn.disabled = SIEMPRE_HABILITAR_BOTON_VIDEOS ? false : !tieneVideosEnPagina;
            btn.title = SIEMPRE_HABILITAR_BOTON_VIDEOS ? 'Ver videos / audio (siempre habilitado para pruebas)' : (tieneVideosEnPagina ? 'Ver videos / audio de esta página' : 'No hay videos en esta página');
        }

        async function descargarArchivoProtegido(url, nombreAlternativo) {
            if (!url) return;
            try {
                const respuesta = await fetch(url, { credentials: 'same-origin' });
                if (!respuesta.ok) {
                    throw new Error('El servidor no autorizo la descarga.');
                }
                const archivo = await respuesta.blob();
                if (!archivo || archivo.size === 0) {
                    throw new Error('El archivo no contiene informacion para descargar.');
                }
                const contenido = respuesta.headers.get('content-disposition') || '';
                const coincidencia = contenido.match(/filename="?([^";]+)"?/i);
                const enlace = document.createElement('a');
                const urlTemporal = URL.createObjectURL(archivo);
                enlace.href = urlTemporal;
                enlace.download = (coincidencia && coincidencia[1]) || nombreAlternativo || 'documento';
                enlace.style.display = 'none';
                document.body.appendChild(enlace);
                enlace.click();
                enlace.remove();
                window.setTimeout(function () { URL.revokeObjectURL(urlTemporal); }, 1000);
            } catch (error) {
                const mensaje = error && error.message ? error.message : 'No fue posible descargar el archivo.';
                if (typeof Swal !== 'undefined') {
                    Swal.fire('No se pudo descargar', mensaje, 'error');
                } else {
                    alert(mensaje);
                }
            }
        }

        function configurarDescargasINE(urlFrente, urlReverso) {
            const botones = [
                { elemento: document.getElementById('btnDescargarINEFrente'), url: urlFrente, nombre: 'INE_frente' },
                { elemento: document.getElementById('btnDescargarINEReverso'), url: urlReverso, nombre: 'INE_reverso' }
            ];
            botones.forEach(function (item) {
                if (!item.elemento) return;
                item.elemento.onclick = null;
                if (item.url) {
                    item.elemento.classList.remove('d-none');
                    item.elemento.onclick = function () {
                        descargarArchivoProtegido(item.url, item.nombre);
                    };
                } else {
                    item.elemento.classList.add('d-none');
                }
            });
        }

        function actualizarBotonDescargarFAD() {
            const btn = document.getElementById('pdfDescargarFADBtn');
            const sep = document.getElementById('pdfDescargarFADSep');
            if (!btn || !sep) return;
            const tipo = typeof window.tipoDocumentoActual !== 'undefined' ? window.tipoDocumentoActual : '';
            const esFAD = tipo === 'FAD_DOC';
            const idCredito = typeof window.idCreditoDocumentoActual !== 'undefined' ? window.idCreditoDocumentoActual : '';
            const puedeDescargarFAD = typeof window.tienePermisoDescargarPDFFAD_DOC !== 'undefined'
                && window.tienePermisoDescargarPDFFAD_DOC;
            const urlDescarga = typeof window.urlDescargaDocumentoActual !== 'undefined'
                ? window.urlDescargaDocumentoActual : '';
            const nombres = {
                FACTURA: 'factura',
                CONTRATO: 'validaciones',
                EVIDENCIA: 'evidencia'
            };

            btn.onclick = null;
            if (esFAD && puedeDescargarFAD && idCredito) {
                btn.title = 'Descargar FAD DOC';
                btn.onclick = function () {
                    window.location.assign('/estadocuenta/descargarPdfFAD_DOC?id=' + encodeURIComponent(idCredito));
                };
                btn.style.display = 'flex';
                sep.style.display = 'block';
                return;
            }

            if (urlDescarga && nombres[tipo]) {
                btn.title = 'Descargar ' + nombres[tipo];
                btn.onclick = function () {
                    descargarArchivoProtegido(urlDescarga, nombres[tipo]);
                };
                btn.style.display = 'flex';
                sep.style.display = 'block';
                return;
            }

            btn.style.display = 'none';
            sep.style.display = 'none';
        }

        // Función para crear marcas de agua "SIN VALOR" en TODO el modal de PDF
        // Solo se aplica a FACTURA, FAD_DOC y VALIDACIONES (no a INE/EVIDENCIA)
        function crearMarcasAguaModalPDF() {
            // Siempre aplicar marcas de agua en FAD_DOC como en los demás PDF (FACTURA, VALIDACIONES)
            // Verificar que sea un PDF con marcas "SIN VALOR" (FACTURA, FAD_DOC, VALIDACIONES)
            // INE usa pdfDoc (sin pdfDocFactura), así que NO debe tener estas marcas
            // EVIDENCIA puede usar marcas de PDFs
            const esPDFConMarcasSINVALOR = typeof pdfDocFactura !== 'undefined' && pdfDocFactura !== null;

            // VERIFICACIÓN ADICIONAL: Verificar el título del modal para excluir solo INE
            const modalTitle = document.querySelector('#modalDocumento .modal-title');
            const tituloTexto = modalTitle ? modalTitle.textContent.trim() : '';
            const esINE = tituloTexto.includes('INE') || tituloTexto === 'INE';

            // Si es INE, NO aplicar marcas de agua del modal (tiene sus propias marcas)
            // EVIDENCIA puede usar marcas de PDFs
            if (esINE) {
                return;
            }

            if (!esPDFConMarcasSINVALOR) {
                return;
            }

            const modalWatermark = document.getElementById('modalPdfWatermark');
            if (!modalWatermark) {
                return;
            }

            // Limpiar marcas anteriores
            const existingLayers = modalWatermark.querySelectorAll('.watermark-layer');
            existingLayers.forEach(layer => layer.remove());

            // Obtener dimensiones del modal body
            const modalBody = document.getElementById('documentoModalBody');
            if (!modalBody) {
                return;
            }

            const modalRect = modalBody.getBoundingClientRect();
            const width = modalRect.width || modalBody.clientWidth || modalBody.offsetWidth;
            const height = modalRect.height || modalBody.clientHeight || modalBody.offsetHeight;

            if (width === 0 || height === 0) {
                return;
            }


            // Detectar si es móvil para ajustar tamaño de marcas de agua
            const esMovil = window.innerWidth <= 768;

            // Configuración para patrón diagonal ordenado que cubra TODO el modal
            // Ajustar tamaño y espaciado para móvil
            const fontSize = esMovil ? '1.5rem' : '2.5rem';
            const layerSpacing = esMovil ? 80 : 120; // Espaciado vertical más pequeño en móvil
            const textSpacing = esMovil ? 100 : 150; // Espaciado horizontal más pequeño en móvil

            // Calcular número de filas y columnas para cubrir TODO el modal
            const numRows = Math.ceil((height * 1.2) / layerSpacing) + 2;
            const numCols = Math.ceil((width * 1.6) / textSpacing) + 5;

            const desplazamientoDiagonalPDF = 80;   // escritorio: subir e izquierda
            const desplazamientoDiagonalPDFMovil = 60; // móvil: bajar e izquierda (como zoom INE)
            for (let row = -8; row < numRows; row++) {
                const layer = document.createElement('div');
                layer.className = 'watermark-layer';

                const topOffset = esMovil ? layerSpacing * 0.1 : layerSpacing * 4;
                let topPos = (row * layerSpacing) - topOffset;
                let leftOffset = (row * (textSpacing * 0.5)) - Math.min(width * 0.2, 200);
                if (esMovil) {
                    topPos += desplazamientoDiagonalPDFMovil;
                    leftOffset -= desplazamientoDiagonalPDFMovil;
                } else {
                    topPos -= desplazamientoDiagonalPDF;
                    leftOffset -= desplazamientoDiagonalPDF;
                }

                // Crear texto con suficientes repeticiones
                const repetitions = numCols + 6;
                const textContent = 'SIN VALOR '.repeat(repetitions);

                // Calcular ancho necesario
                const minWidth = width - leftOffset + (width * 0.3);
                const layerWidth = Math.max(repetitions * textSpacing * 1.2, minWidth);

                layer.textContent = textContent;
                layer.style.cssText = `
                    position: absolute;
                    font-size: ${fontSize};
                    font-weight: bold;
                    color: rgba(220, 20, 20, 0.6) !important;
                    text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.4);
                    transform: rotate(-45deg);
                    transform-origin: center;
                    white-space: nowrap;
                    letter-spacing: 0.5em;
                    z-index: 6 !important;
                    top: ${topPos}px;
                    left: ${leftOffset}px;
                    width: ${layerWidth}px;
                    text-align: center;
                    pointer-events: none;
                    user-select: none;
                    line-height: 1.2;
                    opacity: 1 !important;
                    visibility: visible !important;
                    display: block !important;
                `;
                modalWatermark.appendChild(layer);
            }

        }

        // Variables para zoom dinámico
        let currentZoom = 1;
        let minZoom = 1;
        let maxZoom = 1.75;
        let isDragging = false;
        let startX = 0;
        let startY = 0;
        let scrollLeft = 0;
        let scrollTop = 0;
        let lastTouchDistance = 0;

        function abrirZoomINE(src, tipo) {
            const imgZoom = document.getElementById('imgZoomINE');
            imgZoom.src = src;
            document.getElementById('tituloZoomINE').textContent = 'INE - ' + tipo;

            // Desactivar descarga en imagen de zoom
            if (typeof desactivarDescargaImagen === 'function') {
                desactivarDescargaImagen(imgZoom);
            }

            // Resetear zoom al abrir
            currentZoom = 1;
            resetZoomINE();

            const modal = new bootstrap.Modal(document.getElementById('modalZoomINE'));
            modal.show();

            // Crear marcas de agua después de que la imagen se cargue
            imgZoom.onload = function() {
                // Desactivar descarga después de cargar
                if (typeof desactivarDescargaImagen === 'function') {
                    desactivarDescargaImagen(imgZoom);
                }
                setTimeout(() => {
                    crearMarcasAgua();
                    resetZoomINE();
                }, 200);
            };

            // También crear después de que el modal se muestre (por si ya estaba cargada)
            setTimeout(() => {
                crearMarcasAgua();
                resetZoomINE();
                // Asegurar protección después de que el modal se muestre
                if (typeof desactivarDescargaImagen === 'function') {
                    desactivarDescargaImagen(imgZoom);
                }
            }, 300);

            // Prevenir scroll del body cuando el modal está abierto
            document.body.style.overflow = 'hidden';
        }

        // Funciones de zoom
        function zoomInINE() {
            if (currentZoom < maxZoom) {
                const previousZoom = currentZoom;
                currentZoom = Math.min(currentZoom + 0.25, maxZoom);
                applyZoom(previousZoom);
            }
        }

        function zoomOutINE() {
            if (currentZoom > minZoom) {
                const previousZoom = currentZoom;
                currentZoom = Math.max(currentZoom - 0.25, minZoom);
                applyZoom(previousZoom);
            }
        }

        function resetZoomINE() {
            const img = document.getElementById('imgZoomINE');
            const modalBody = document.getElementById('zoomModalBody');
            const wrapper = document.getElementById('zoomWrapper');

            // Resetear zoom
            currentZoom = 1;

            // Resetear completamente los estilos de la imagen para que se comporte como al inicio
            if (img) {
                img.style.width = '';
                img.style.height = '';
                img.style.maxWidth = '95vw';
                img.style.maxHeight = 'calc(100vh - 140px)';
            }

            // Resetear overlay de marca de agua
            if (wrapper) {
                const overlay = wrapper.querySelector('.watermark-overlay-zoom');
                if (overlay) {
                    overlay.style.width = '';
                    overlay.style.height = '';
                }
            }

            // Resetear wrapper
            if (wrapper) {
                wrapper.style.width = '';
                wrapper.style.height = '';
                wrapper.style.minWidth = '';
                wrapper.style.minHeight = '';
                wrapper.style.padding = '20px';
                wrapper.style.alignItems = 'center';
                wrapper.style.justifyContent = 'center';
            }

            // Esperar a que la imagen se ajuste naturalmente y luego centrar
            requestAnimationFrame(() => {
                setTimeout(() => {
                    if (modalBody) {
                        // Centrar el scroll
                        const scrollLeft = (modalBody.scrollWidth - modalBody.clientWidth) / 2;
                        const scrollTop = (modalBody.scrollHeight - modalBody.clientHeight) / 2;
                        modalBody.scrollLeft = Math.max(0, scrollLeft);
                        modalBody.scrollTop = Math.max(0, scrollTop);
                    }
                    // Actualizar nivel de zoom
                    const zoomLevel = document.getElementById('zoomLevelINE');
                    if (zoomLevel) {
                        zoomLevel.textContent = '100%';
                    }
                    var btnOut = document.getElementById('btnZoomOutINE');
                    var btnIn = document.getElementById('btnZoomInINE');
                    if (btnOut) { btnOut.disabled = currentZoom <= minZoom; btnOut.style.display = ''; }
                    if (btnIn) { btnIn.disabled = currentZoom >= maxZoom; btnIn.style.display = ''; }
                    // Recrear marcas de agua con el tamaño natural
                    crearMarcasAgua();
                }, 300);
            });
        }

        function applyZoom(previousZoom = 1) {
            const container = document.getElementById('zoomContainer');
            const zoomLevel = document.getElementById('zoomLevelINE');
            const modalBody = document.getElementById('zoomModalBody');
            const img = document.getElementById('imgZoomINE');
            const wrapper = document.getElementById('zoomWrapper');

            if (container && img && modalBody) {
                const naturalWidth = img.naturalWidth || img.offsetWidth;
                const naturalHeight = img.naturalHeight || img.offsetHeight;

                if (naturalWidth > 0 && naturalHeight > 0) {
                    const scaledWidth = naturalWidth * currentZoom;
                    const scaledHeight = naturalHeight * currentZoom;

                    // Zoom por tamaño real (evita recortes por transform)
                    img.style.width = `${scaledWidth}px`;
                    img.style.height = `${scaledHeight}px`;
                    if (currentZoom > 1) {
                        img.style.maxWidth = 'none';
                        img.style.maxHeight = 'none';
                    } else {
                        img.style.maxWidth = '95vw';
                        img.style.maxHeight = 'calc(100vh - 140px)';
                    }

                    // Overlay de marca de agua sigue el tamaño real de la imagen
                    const overlay = container.querySelector('.watermark-overlay-zoom');
                    if (overlay) {
                        overlay.style.width = `${scaledWidth}px`;
                        overlay.style.height = `${scaledHeight}px`;
                        overlay.style.left = '';
                        overlay.style.top = '';
                    }

                    // Wrapper más grande para permitir scroll en todas las direcciones
                    if (wrapper) {
                        const bodyWidth = modalBody.clientWidth;
                        const bodyHeight = modalBody.clientHeight;

                        // Padding suficiente para permitir scroll completo en todas las direcciones
                        const padding = 100;
                        const wrapperWidth = scaledWidth + (padding * 2);
                        const wrapperHeight = scaledHeight + (padding * 2);

                        wrapper.style.width = `${wrapperWidth}px`;
                        wrapper.style.height = `${wrapperHeight}px`;
                        wrapper.style.minWidth = `${wrapperWidth}px`;
                        wrapper.style.minHeight = `${wrapperHeight}px`;
                        wrapper.style.padding = `${padding}px`;

                        // Cuando hay zoom, alinear arriba/izquierda
                        if (currentZoom > 1) {
                            wrapper.style.alignItems = 'flex-start';
                            wrapper.style.justifyContent = 'flex-start';

                            // Si es un nuevo zoom (no estaba en zoom antes), resetear scroll a arriba
                            // Si ya estaba en zoom, mantener posición relativa
                            setTimeout(() => {
                                if (previousZoom <= 1) {
                                    // Primera vez que se hace zoom, empezar desde arriba
                                    modalBody.scrollTop = 0;
                                    modalBody.scrollLeft = 0;
                                }
                                // Si ya estaba en zoom, permitir scroll libre (no forzar posición)
                            }, 150);
                        } else {
                            // Cuando vuelve a 100%, resetear completamente para que se comporte como al inicio
                            // Remover estilos forzados y dejar que la imagen se ajuste naturalmente
                            img.style.width = '';
                            img.style.height = '';
                            img.style.maxWidth = '95vw';
                            img.style.maxHeight = 'calc(100vh - 140px)';

                            // Resetear wrapper
                            wrapper.style.width = '';
                            wrapper.style.height = '';
                            wrapper.style.minWidth = '';
                            wrapper.style.minHeight = '';
                            wrapper.style.padding = '20px';
                            wrapper.style.alignItems = 'center';
                            wrapper.style.justifyContent = 'center';

                            // Resetear overlay
                            if (overlay) {
                                overlay.style.width = '';
                                overlay.style.height = '';
                            }

                            // Centrar cuando vuelve a zoom normal - esperar a que se ajuste naturalmente
                            requestAnimationFrame(() => {
                                setTimeout(() => {
                                    const scrollLeft = (modalBody.scrollWidth - modalBody.clientWidth) / 2;
                                    const scrollTop = (modalBody.scrollHeight - modalBody.clientHeight) / 2;
                                    modalBody.scrollLeft = Math.max(0, scrollLeft);
                                    modalBody.scrollTop = Math.max(0, scrollTop);
                                    // Recrear marcas de agua
                                    crearMarcasAgua();
                                }, 300);
                            });
                        }
                    }
                }
            }

            if (zoomLevel) {
                zoomLevel.textContent = Math.round(currentZoom * 100) + '%';
            }
            var btnOut = document.getElementById('btnZoomOutINE');
            var btnIn = document.getElementById('btnZoomInINE');
            if (btnOut) {
                btnOut.disabled = currentZoom <= minZoom;
                btnOut.style.display = '';
            }
            if (btnIn) {
                btnIn.disabled = currentZoom >= maxZoom;
                btnIn.style.display = '';
            }

            if (modalBody) {
                modalBody.style.cursor = currentZoom > 1 ? 'grab' : 'default';
                if (img) {
                    img.style.cursor = currentZoom > 1 ? 'grab' : 'default';
                }
            }

            // Reajustar marcas de agua cada vez que cambia el zoom para que cubran toda la imagen
            setTimeout(() => {
                crearMarcasAgua();
            }, 280);
        }

        // Zoom con scroll del mouse
        document.addEventListener('wheel', function(e) {
            const modal = document.getElementById('modalZoomINE');
            if (modal && modal.classList.contains('show')) {
                const modalBody = document.getElementById('zoomModalBody');
                const imgZoom = document.getElementById('imgZoomINE');
                const container = document.getElementById('zoomContainer');

                // Verificar si el evento es dentro del modal
                if (modalBody && (modalBody.contains(e.target) || container && container.contains(e.target))) {
                    // Si hay zoom aplicado, permitir scroll normal
                    if (currentZoom > 1) {
                        // Si se presiona Ctrl o Cmd, hacer zoom en lugar de scroll
                        if (e.ctrlKey || e.metaKey) {
                            e.preventDefault();
                            if (e.deltaY < 0) {
                                zoomInINE();
                            } else {
                                zoomOutINE();
                            }
                        }
                        // Si no hay Ctrl, permitir scroll normal para moverse por la imagen
                    } else {
                        // Si no hay zoom, hacer zoom con scroll
                        e.preventDefault();
                        if (e.deltaY < 0) {
                            zoomInINE();
                        } else {
                            zoomOutINE();
                        }
                    }
                }
            }
        }, { passive: false });

        // Manejo de touch para zoom con pinch y drag
        function handleZoomTouchStart(e) {
            if (e.touches.length === 2) {
                // Pinch zoom
                e.preventDefault();
                const touch1 = e.touches[0];
                const touch2 = e.touches[1];
                lastTouchDistance = Math.hypot(
                    touch2.clientX - touch1.clientX,
                    touch2.clientY - touch1.clientY
                );
            } else if (e.touches.length === 1 && currentZoom > 1) {
                // Drag cuando hay zoom - permitir arrastrar la imagen
                e.preventDefault();
                isDragging = true;
                startX = e.touches[0].clientX;
                startY = e.touches[0].clientY;
                const modalBody = document.getElementById('zoomModalBody');
                scrollLeft = modalBody.scrollLeft;
                scrollTop = modalBody.scrollTop;
            }
        }

        function handleZoomTouchMove(e) {
            if (e.touches.length === 2) {
                // Pinch zoom
                e.preventDefault();
                const touch1 = e.touches[0];
                const touch2 = e.touches[1];
                const distance = Math.hypot(
                    touch2.clientX - touch1.clientX,
                    touch2.clientY - touch1.clientY
                );

                if (lastTouchDistance > 0) {
                    const scale = distance / lastTouchDistance;
                    currentZoom = Math.max(minZoom, Math.min(maxZoom, currentZoom * scale));
                    applyZoom();
                }

                lastTouchDistance = distance;
            } else if (isDragging && currentZoom > 1) {
                // Drag para mover la imagen cuando hay zoom
                e.preventDefault();
                const modalBody = document.getElementById('zoomModalBody');
                const x = e.touches[0].clientX;
                const y = e.touches[0].clientY;
                const walkX = (startX - x);
                const walkY = (startY - y);
                modalBody.scrollLeft = scrollLeft + walkX;
                modalBody.scrollTop = scrollTop + walkY;
            }
        }

        function handleZoomTouchEnd(e) {
            isDragging = false;
            lastTouchDistance = 0;
        }

        // Drag con mouse cuando hay zoom
        let isMouseDragging = false;
        let mouseStartX = 0;
        let mouseStartY = 0;
        let mouseScrollLeft = 0;
        let mouseScrollTop = 0;

        document.addEventListener('mousedown', function(e) {
            const modal = document.getElementById('modalZoomINE');
            if (modal && modal.classList.contains('show') && currentZoom > 1) {
                const modalBody = document.getElementById('zoomModalBody');
                if (modalBody && (modalBody.contains(e.target) || document.getElementById('zoomContainer').contains(e.target))) {
                    isMouseDragging = true;
                    mouseStartX = e.clientX;
                    mouseStartY = e.clientY;
                    mouseScrollLeft = modalBody.scrollLeft;
                    mouseScrollTop = modalBody.scrollTop;
                    modalBody.style.cursor = 'grabbing';
                    e.preventDefault();
                }
            }
        });

        document.addEventListener('mousemove', function(e) {
            if (isMouseDragging && currentZoom > 1) {
                const modalBody = document.getElementById('zoomModalBody');
                if (modalBody) {
                    const walkX = (mouseStartX - e.clientX);
                    const walkY = (mouseStartY - e.clientY);
                    modalBody.scrollLeft = mouseScrollLeft + walkX;
                    modalBody.scrollTop = mouseScrollTop + walkY;
                }
            }
        });

        document.addEventListener('mouseup', function() {
            if (isMouseDragging) {
                isMouseDragging = false;
                const modalBody = document.getElementById('zoomModalBody');
                if (modalBody) {
                    modalBody.style.cursor = currentZoom > 1 ? 'grab' : 'default';
                }
            }
        });

        // ========================================
        // PROTECCIÓN COMPLETA PARA VISOR DE PDF
        // ========================================

        // Función mejorada para desactivar descarga de imágenes y canvas
        function desactivarDescargaImagen(element) {
            if (!element) return;

            // Prevenir clic derecho (menú contextual)
            element.addEventListener('contextmenu', function(e) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }, true);

            // Prevenir arrastrar y soltar
            element.addEventListener('dragstart', function(e) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }, true);

            // Prevenir selección de texto/imagen
            element.addEventListener('selectstart', function(e) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }, true);

            // Prevenir copiar (Ctrl+C)
            element.addEventListener('copy', function(e) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }, true);

            // Prevenir todos los eventos de puntero que podrían usarse para copiar
            element.addEventListener('pointerdown', function(e) {
                if (e.button === 2) { // Clic derecho
                    e.preventDefault();
                    e.stopPropagation();
                    return false;
                }
            }, true);

            element.addEventListener('mousedown', function(e) {
                if (e.button === 2) { // Clic derecho
                    e.preventDefault();
                    e.stopPropagation();
                    return false;
                }
            }, true);

            // Estilos CSS para prevenir selección
            element.style.userSelect = 'none';
            element.style.webkitUserSelect = 'none';
            element.style.mozUserSelect = 'none';
            element.style.msUserSelect = 'none';
            element.style.webkitUserDrag = 'none';
            element.style.khtmlUserDrag = 'none';
            element.style.userDrag = 'none';
            element.setAttribute('draggable', 'false');
            element.setAttribute('oncontextmenu', 'return false;');

            // Para canvas, también prevenir toDataURL y exportación
            if (element.tagName === 'CANVAS') {
                // Envolver toDataURL para que devuelva vacío
                const originalToDataURL = element.toDataURL;
                element.toDataURL = function() {
                    console.warn('toDataURL bloqueado por seguridad');
                    return 'data:,';
                };

                // Bloquear getImageData si es posible
                try {
                    const ctx = element.getContext('2d');
                    if (ctx) {
                        const originalGetImageData = ctx.getImageData;
                        ctx.getImageData = function() {
                            console.warn('getImageData bloqueado por seguridad');
                            throw new Error('Operación no permitida');
                        };
                    }
                } catch (e) {
                }
            }
        }

        // Proteger todo el contenedor del PDF (marcas de agua y bloqueo de descarga/copia para todos, igual que otros PDF)
        function protegerContenedorPDF() {
            const pdfContainer = document.getElementById('documentoPdfContainer');
            const pdfWrapper = document.getElementById('documentoWrapper');
            const pdfViewerContainer = document.getElementById('pdfViewerContainer');
            const pdfCanvas = document.getElementById('pdfCanvas');
            const modalBody = document.getElementById('documentoModalBody');

            [pdfContainer, pdfWrapper, pdfViewerContainer, modalBody].forEach(container => {
                if (container) {
                    desactivarDescargaImagen(container);
                }
            });

            if (pdfCanvas) {
                desactivarDescargaImagen(pdfCanvas);

                let overlay = pdfCanvas.parentElement.querySelector('.canvas-protection-overlay');
                if (!overlay) {
                    overlay = document.createElement('div');
                    overlay.className = 'canvas-protection-overlay';
                    overlay.style.cssText = `
                        position: absolute;
                        top: 0;
                        left: 0;
                        width: 100%;
                        height: 100%;
                        z-index: 5;
                        pointer-events: none;
                    `;
                    pdfCanvas.parentElement.style.position = 'relative';
                    pdfCanvas.parentElement.appendChild(overlay);

                    overlay.style.pointerEvents = 'auto';
                    desactivarDescargaImagen(overlay);
                }
            }
        }

        // Prevenir atajos de teclado para guardar/descargar en los modales
        function prevenirAtajosDescarga(modalId) {
            const modal = document.getElementById(modalId);
            if (!modal) return;

            modal.addEventListener('keydown', function(e) {
                // Prevenir Ctrl+S / Cmd+S (Guardar)
                if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                    e.preventDefault();
                    e.stopPropagation();
                    return false;
                }
                // Prevenir Ctrl+P / Cmd+P (Imprimir)
                if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
                    e.preventDefault();
                    e.stopPropagation();
                    return false;
                }
                // Prevenir Ctrl+C / Cmd+C (Copiar)
                if ((e.ctrlKey || e.metaKey) && e.key === 'c') {
                    e.preventDefault();
                    e.stopPropagation();
                    return false;
                }
                // Prevenir Ctrl+A / Cmd+A (Seleccionar todo)
                if ((e.ctrlKey || e.metaKey) && e.key === 'a') {
                    e.preventDefault();
                    e.stopPropagation();
                    return false;
                }
                // Prevenir F12 (Herramientas de desarrollador)
                if (e.key === 'F12') {
                    e.preventDefault();
                    return false;
                }
                // Prevenir Ctrl+Shift+I (Herramientas de desarrollador)
                if ((e.ctrlKey || e.metaKey) && e.shiftKey && e.key === 'I') {
                    e.preventDefault();
                    return false;
                }
                // Prevenir Ctrl+Shift+J (Consola)
                if ((e.ctrlKey || e.metaKey) && e.shiftKey && e.key === 'J') {
                    e.preventDefault();
                    return false;
                }
                // Prevenir Ctrl+U (Ver código fuente)
                if ((e.ctrlKey || e.metaKey) && e.key === 'u') {
                    e.preventDefault();
                    return false;
                }
            });
        }

        // Crear marcas de agua cuando se cargan las imágenes del INE
        document.addEventListener('DOMContentLoaded', function() {
            // Observar cuando se cargan las imágenes del INE
            const imgFrente = document.getElementById('imgINEfrente');
            const imgReverso = document.getElementById('imgINEreverso');
            const imgZoom = document.getElementById('imgZoomINE');
            const imgDocumento = document.getElementById('imgDocumento');

            // Desactivar descarga en imágenes del INE
            [imgFrente, imgReverso].forEach(img => {
                if (img) {
                    desactivarDescargaImagen(img);
                    img.addEventListener('load', function() {
                        setTimeout(() => {
                            crearMarcasAgua();
                        }, 200);
                    });
                    // En móvil el click puede no dispararse por el overlay o el delay; touchend abre el zoom
                    img.addEventListener('touchend', function(e) {
                        if (e.changedTouches && e.changedTouches.length === 1 && typeof abrirZoomINE === 'function') {
                            const touch = e.changedTouches[0];
                            const tipo = this.id === 'imgINEfrente' ? 'Frente' : 'Reverso';
                            abrirZoomINE(this.src, tipo);
                            e.preventDefault();
                        }
                    }, { passive: false });
                }
            });

            // Desactivar descarga en imagen de zoom del INE
            if (imgZoom) {
                desactivarDescargaImagen(imgZoom);
            }

            // Observar cuando se carga la imagen de zoom del INE
            if (imgZoom) {
                imgZoom.addEventListener('load', function() {
                    desactivarDescargaImagen(imgZoom);
                });
            }

            // Observar cuando se carga la imagen de documentos (Legacy - ya no se usa para EVIDENCIA que ahora es PDF)
            // Este código se mantiene por compatibilidad pero EVIDENCIA ahora siempre usa PDF.js
            if (imgDocumento) {
                desactivarDescargaImagen(imgDocumento);
                imgDocumento.addEventListener('load', function() {
                    setTimeout(() => {
                        crearMarcasAgua();
                        desactivarDescargaImagen(imgDocumento);
                        if (typeof aplicarMarcasAguaEVIDENCIA === 'function') {
                            aplicarMarcasAguaEVIDENCIA(0);
                            setTimeout(function() { aplicarMarcasAguaEVIDENCIA(0); }, 250);
                        }
                    }, 150);
                });
            }

            // Prevenir atajos de teclado en los modales
            prevenirAtajosDescarga('modalINE');
            prevenirAtajosDescarga('modalZoomINE');
            prevenirAtajosDescarga('modalDocumento');

            // Crear marcas de agua cuando se muestra el modal de documentos
            const modalDocumento = document.getElementById('modalDocumento');
            if (modalDocumento) {
                // Crear marcas de agua "SIN VALOR" en TODO el modal cuando se muestre (solo para PDFs)
                modalDocumento.addEventListener('shown.bs.modal', function() {
                    setTimeout(() => {
                        if (typeof crearMarcasAguaModalPDF === 'function') {
                            crearMarcasAguaModalPDF();
                        }
                    }, 300);
                });

                // Limpiar marcas de agua y estado cuando se cierre el modal
                modalDocumento.addEventListener('hidden.bs.modal', function() {
                    const modalWatermark = document.getElementById('modalPdfWatermark');
                    if (modalWatermark) {
                        const existingLayers = modalWatermark.querySelectorAll('.watermark-layer');
                        existingLayers.forEach(layer => layer.remove());
                    }
                    window.tipoDocumentoActual = null;
                    window.urlDocumentoActual = null;
                    window.urlDescargaDocumentoActual = null;
                    window.idCreditoDocumentoActual = null;
                    window.paginasConMediaFAD_DOC = null;
                    const pdfVideosBtn = document.getElementById('pdfVideosBtn');
                    const pdfVideosSep = document.getElementById('pdfVideosSep');
                    if (pdfVideosBtn) pdfVideosBtn.classList.remove('visible-solo-fad-doc');
                    if (pdfVideosSep) pdfVideosSep.classList.remove('visible-solo-fad-doc');
                    if (typeof actualizarBotonDescargarFAD === 'function') actualizarBotonDescargarFAD();
                    var zgPdf = document.getElementById('pdfControlsZoomGroup');
                    if (zgPdf) {
                        zgPdf.classList.remove('d-none');
                        zgPdf.classList.add('d-inline-flex');
                        zgPdf.style.removeProperty('display');
                    }
                });

                // Actualizar marcas de agua cuando cambie el tamaño de la ventana (solo si el modal está abierto)
                let resizeTimeout;
                window.addEventListener('resize', function() {
                    if (modalDocumento.classList.contains('show')) {
                        clearTimeout(resizeTimeout);
                        resizeTimeout = setTimeout(() => {
                            if (typeof crearMarcasAguaModalPDF === 'function') {
                                crearMarcasAguaModalPDF();
                            }
                        }, 300);
                    }
                });

                // Prevenir scroll del modal cuando se abre
                modalDocumento.addEventListener('show.bs.modal', function() {
                    // Guardar la posición actual del scroll
                    const scrollY = window.scrollY;

                    // Prevenir scroll en el body y html usando position fixed
                    document.body.style.position = 'fixed';
                    document.body.style.top = `-${scrollY}px`;
                    document.body.style.width = '100%';
                    document.body.style.overflow = 'hidden';
                    document.body.style.overflowX = 'hidden';
                    document.body.style.overflowY = 'hidden';
                    document.body.style.paddingRight = '0';

                    document.documentElement.style.overflow = 'hidden';
                    document.documentElement.style.overflowX = 'hidden';
                    document.documentElement.style.overflowY = 'hidden';
                    document.documentElement.style.paddingRight = '0';

                    // Asegurar que el modal NO tenga scroll
                    modalDocumento.style.overflow = 'hidden';
                    modalDocumento.style.overflowX = 'hidden';
                    modalDocumento.style.overflowY = 'hidden';

                    // Asegurar que el modal-dialog y modal-content no tengan scroll
                    const modalDialog = modalDocumento.querySelector('.modal-dialog');
                    const modalContent = modalDocumento.querySelector('.modal-content');
                    const modalBody = modalDocumento.querySelector('.modal-body');
                    const modalHeader = modalDocumento.querySelector('.modal-header');

                    if (modalDialog) {
                        modalDialog.style.overflow = 'hidden';
                        modalDialog.style.overflowX = 'hidden';
                        modalDialog.style.overflowY = 'hidden';
                    }
                    if (modalContent) {
                        modalContent.style.overflow = 'hidden';
                        modalContent.style.overflowX = 'hidden';
                        modalContent.style.overflowY = 'hidden';
                    }
                    if (modalBody) {
                        modalBody.style.overflow = 'hidden';
                        modalBody.style.overflowX = 'hidden';
                        modalBody.style.overflowY = 'hidden';
                    }
                    if (modalHeader) {
                        modalHeader.style.overflow = 'hidden';
                        modalHeader.style.overflowX = 'hidden';
                        modalHeader.style.overflowY = 'hidden';
                    }

                    // Prevenir scroll en el backdrop
                    const backdrop = document.querySelector('.modal-backdrop');
                    if (backdrop) {
                        backdrop.style.overflow = 'hidden';
                        backdrop.style.overflowX = 'hidden';
                        backdrop.style.overflowY = 'hidden';
                    }
                });

                modalDocumento.addEventListener('shown.bs.modal', function() {
                    setTimeout(() => {
                        crearMarcasAgua();
                        // Asegurar que la imagen de documento tenga protección
                        const imgDoc = document.getElementById('imgDocumento');
                        if (imgDoc) {
                            desactivarDescargaImagen(imgDoc);
                        }
                        // Si es EVIDENCIA (imagen), aplicar marcas con varios reintentos (imagen puede cargar después)
                        const titulo = document.querySelector('#modalDocumento .modal-title');
                        const esEvidencia = titulo && (titulo.textContent.trim() === 'EVIDENCIA' || titulo.textContent.trim().includes('EVIDENCIA'));
                        if (esEvidencia && typeof aplicarMarcasAguaEVIDENCIA === 'function') {
                            aplicarMarcasAguaEVIDENCIA(0);
                            [200, 450, 750, 1100].forEach(function(ms) { setTimeout(function() { aplicarMarcasAguaEVIDENCIA(0); }, ms); });
                        } else {
                            setTimeout(crearMarcasAgua, 450);
                        }
                        // BLOQUEO COMPLETO DEL CLICK DERECHO EN EL VISOR DE PDF
                        bloquearClickDerechoPDF();
                    }, 300);
                });

                // Limpiar cuando se cierre el modal para evitar overlays bloqueantes
                modalDocumento.addEventListener('hidden.bs.modal', function() {
                    // Restaurar scroll del body y html cuando se cierra el modal
                    const scrollY = document.body.style.top;
                    document.body.style.position = '';
                    document.body.style.top = '';
                    document.body.style.width = '';
                    document.body.style.overflow = '';
                    document.body.style.overflowX = '';
                    document.body.style.overflowY = '';
                    document.body.style.paddingRight = '';

                    document.documentElement.style.overflow = '';
                    document.documentElement.style.overflowX = '';
                    document.documentElement.style.overflowY = '';
                    document.documentElement.style.paddingRight = '';

                    // Restaurar la posición del scroll si había una guardada
                    if (scrollY) {
                        window.scrollTo(0, parseInt(scrollY || '0') * -1);
                    }

                    // Limpiar el embed si existe
                    const embedContainer = document.getElementById('visorPdfEmbed');
                    if (embedContainer) {
                        const embed = embedContainer.querySelector('embed');
                        if (embed) {
                            embed.src = '';
                        }
                        embedContainer.innerHTML = '';
                        embedContainer.style.display = 'none';
                    }

                    // Asegurar que el body esté limpio
                    document.body.classList.remove('modal-open');
                    document.body.style.overflow = '';
                    document.body.style.paddingRight = '';

                    // Remover cualquier backdrop residual
                    const backdrops = document.querySelectorAll('.modal-backdrop');
                    backdrops.forEach(backdrop => backdrop.remove());
                });
            }

            // Cuando se muestra el modal de zoom del INE, asegurar protección
            const modalZoomINE = document.getElementById('modalZoomINE');
            if (modalZoomINE) {
                modalZoomINE.addEventListener('shown.bs.modal', function() {
                    setTimeout(() => {
                        const imgZoom = document.getElementById('imgZoomINE');
                        if (imgZoom) {
                            desactivarDescargaImagen(imgZoom);
                        }
                    }, 300);
                });
            }

            // Cuando se muestra el modal del INE, asegurar protección y crear marcas de agua (layout ya estable)
            const modalINE = document.getElementById('modalINE');
            if (modalINE) {
                modalINE.addEventListener('shown.bs.modal', function() {
                    setTimeout(() => {
                        const imgFrente = document.getElementById('imgINEfrente');
                        const imgReverso = document.getElementById('imgINEreverso');
                        if (imgFrente) desactivarDescargaImagen(imgFrente);
                        if (imgReverso) desactivarDescargaImagen(imgReverso);
                    }, 300);
                    // Crear marcas de agua cuando el modal está totalmente visible (dimensiones ya correctas)
                    setTimeout(() => {
                        if (typeof crearMarcasAgua === 'function') {
                            crearMarcasAgua();
                        }
                    }, 200);
                });
                modalINE.addEventListener('hidden.bs.modal', function() {
                    configurarDescargasINE('', '');
                });
            }
        });

        // Función para bloquear TODAS las combinaciones posibles del click derecho en el visor de PDF
        function bloquearClickDerechoPDF() {
            const embedContainer = document.getElementById('visorPdfEmbed');
            if (!embedContainer) return;

            // Lista de todos los elementos relacionados con el PDF que necesitan protección
            const elementosPDF = [
                embedContainer,
                embedContainer.querySelector('#pdfWrapperContrato'),
                embedContainer.querySelector('#watermarkOverlayPdf'),
                embedContainer.querySelector('#pdfProtectionOverlay'),
                embedContainer.querySelector('iframe'),
                embedContainer.querySelector('.watermark-container')
            ].filter(el => el !== null);

            // Agregar menuOverlay solo si existe (solo para CONTRATO)
            const menuOverlay = embedContainer.querySelector('#pdfMenuOverlay');
            if (menuOverlay) {
                elementosPDF.push(menuOverlay);
            }

            // Función para bloquear evento
            const bloquearEvento = function(e) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                return false;
            };

            // Bloquear contextmenu (click derecho) en todos los elementos
            elementosPDF.forEach(elemento => {
                if (elemento) {
                    // Bloquear contextmenu
                    elemento.addEventListener('contextmenu', bloquearEvento, true);

                    // Bloquear mousedown del botón derecho (button === 2)
                    elemento.addEventListener('mousedown', function(e) {
                        if (e.button === 2) {
                            bloquearEvento(e);
                        }
                    }, true);

                    // Bloquear mouseup del botón derecho
                    elemento.addEventListener('mouseup', function(e) {
                        if (e.button === 2) {
                            bloquearEvento(e);
                        }
                    }, true);

                    // Bloquear auxclick (click del botón derecho)
                    elemento.addEventListener('auxclick', function(e) {
                        if (e.button === 2) {
                            bloquearEvento(e);
                        }
                    }, true);
                }
            });

            // Bloquear a nivel de documento cuando el evento viene del área del PDF
            const bloquearEnDocumento = function(e) {
                const target = e.target;
                // Verificar si el target está dentro del área del PDF
                if (embedContainer && (embedContainer.contains(target) || elementosPDF.some(el => el && el.contains(target)))) {
                    bloquearEvento(e);
                }
            };

            // Bloquear contextmenu a nivel de documento (capture phase para máxima prioridad)
            const docContextHandler = bloquearEnDocumento;
            document.addEventListener('contextmenu', docContextHandler, { capture: true, passive: false });

            // Bloquear mousedown a nivel de documento
            const docMouseDownHandler = function(e) {
                if (e.button === 2) {
                    bloquearEnDocumento(e);
                }
            };
            document.addEventListener('mousedown', docMouseDownHandler, { capture: true, passive: false });

            // Bloquear mouseup a nivel de documento
            const docMouseUpHandler = function(e) {
                if (e.button === 2) {
                    bloquearEnDocumento(e);
                }
            };
            document.addEventListener('mouseup', docMouseUpHandler, { capture: true, passive: false });

            // Bloquear auxclick a nivel de documento
            const docAuxClickHandler = function(e) {
                if (e.button === 2) {
                    bloquearEnDocumento(e);
                }
            };
            document.addEventListener('auxclick', docAuxClickHandler, { capture: true, passive: false });

            // Bloquear a nivel de window (máxima prioridad)
            const bloquearEnWindow = function(e) {
                const target = e.target;
                if (embedContainer && (embedContainer.contains(target) || elementosPDF.some(el => el && el.contains(target)))) {
                    bloquearEvento(e);
                }
            };

            const winContextHandler = bloquearEnWindow;
            window.addEventListener('contextmenu', winContextHandler, { capture: true, passive: false });

            const winMouseDownHandler = function(e) {
                if (e.button === 2) {
                    bloquearEnWindow(e);
                }
            };
            window.addEventListener('mousedown', winMouseDownHandler, { capture: true, passive: false });

            const winMouseUpHandler = function(e) {
                if (e.button === 2) {
                    bloquearEnWindow(e);
                }
            };
            window.addEventListener('mouseup', winMouseUpHandler, { capture: true, passive: false });

            const winAuxClickHandler = function(e) {
                if (e.button === 2) {
                    bloquearEnWindow(e);
                }
            };
            window.addEventListener('auxclick', winAuxClickHandler, { capture: true, passive: false });

            // Limpiar listeners cuando se cierre el modal
            const modalDocumento = document.getElementById('modalDocumento');
            if (modalDocumento) {
                modalDocumento.addEventListener('hidden.bs.modal', function() {
                    document.removeEventListener('contextmenu', docContextHandler, { capture: true });
                    document.removeEventListener('mousedown', docMouseDownHandler, { capture: true });
                    document.removeEventListener('mouseup', docMouseUpHandler, { capture: true });
                    document.removeEventListener('auxclick', docAuxClickHandler, { capture: true });
                    window.removeEventListener('contextmenu', winContextHandler, { capture: true });
                    window.removeEventListener('mousedown', winMouseDownHandler, { capture: true });
                    window.removeEventListener('mouseup', winMouseUpHandler, { capture: true });
                    window.removeEventListener('auxclick', winAuxClickHandler, { capture: true });
                }, { once: true });
            }

            // Intentar bloquear dentro del iframe si es posible (puede fallar por CORS)
            const iframe = embedContainer.querySelector('iframe');
            if (iframe) {
                iframe.addEventListener('load', function() {
                    try {
                        const iframeDoc = iframe.contentDocument || iframe.contentWindow.document;
                        if (iframeDoc) {
                            // Bloquear en el documento del iframe
                            iframeDoc.addEventListener('contextmenu', bloquearEvento, true);
                            iframeDoc.addEventListener('mousedown', function(e) {
                                if (e.button === 2) bloquearEvento(e);
                            }, true);
                            iframeDoc.addEventListener('mouseup', function(e) {
                                if (e.button === 2) bloquearEvento(e);
                            }, true);
                            iframeDoc.addEventListener('auxclick', function(e) {
                                if (e.button === 2) bloquearEvento(e);
                            }, true);

                            // Bloquear en el body del iframe
                            if (iframeDoc.body) {
                                iframeDoc.body.addEventListener('contextmenu', bloquearEvento, true);
                                iframeDoc.body.addEventListener('mousedown', function(e) {
                                    if (e.button === 2) bloquearEvento(e);
                                }, true);
                                iframeDoc.body.addEventListener('mouseup', function(e) {
                                    if (e.button === 2) bloquearEvento(e);
                                }, true);
                                iframeDoc.body.addEventListener('auxclick', function(e) {
                                    if (e.button === 2) bloquearEvento(e);
                                }, true);
                            }
                        }
                    } catch (e) {
                        // Error de CORS - normal cuando el iframe carga contenido de otro dominio
                        // Los bloqueos externos seguirán funcionando
                    }
                });
            }
        }

        // NOTA: El sistema de zoom de iframe ha sido desactivado
        // Todos los documentos (FAD_DOC, FACTURA, VALIDACIONES) son PDFs
        // y usan SOLO el sistema de zoom de PDF.js (pdfScale, pdfZoomIn, pdfZoomOut)

        function cerrarZoomINE() {
            const modal = bootstrap.Modal.getInstance(document.getElementById('modalZoomINE'));
            if (modal) {
                modal.hide();
                document.body.style.overflow = '';
            }
        }

        // Manejo de gestos táctiles para cerrar (swipe down) - solo si no hay zoom
        function handleTouchStart(e) {
            if (currentZoom <= 1) {
                touchStartY = e.touches[0].clientY;
            }
        }

        function handleTouchMove(e) {
            if (currentZoom <= 1) {
                touchEndY = e.touches[0].clientY;
            }
        }

        function handleTouchEnd(e) {
            // Si el usuario hace swipe hacia abajo significativo y no hay zoom, cerrar
            if (currentZoom <= 1 && touchEndY - touchStartY > 100) {
                cerrarZoomINE();
            }
            touchStartY = 0;
            touchEndY = 0;
        }

        // Cerrar con ESC (solo desktop)
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const modalZoom = bootstrap.Modal.getInstance(document.getElementById('modalZoomINE'));
                if (modalZoom) {
                    modalZoom.hide();
                    document.body.style.overflow = '';
                }
            }
        });

        // Restaurar overflow y resetear zoom cuando se cierra el modal
        document.getElementById('modalZoomINE').addEventListener('hidden.bs.modal', function() {
            document.body.style.overflow = '';
            resetZoomINE();
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- PDF.js se importa como ES module en el layout (deferred): no usar pdfjsLib en scripts inline hasta DOMContentLoaded -->

    <!-- CSS adicional para mayor protección -->
    <style>
        /* Protección adicional para el canvas del PDF */
        #pdfCanvas,
        #documentoPdfContainer,
        #documentoWrapper,
        #pdfViewerContainer {
            -webkit-user-select: none !important;
            -moz-user-select: none !important;
            -ms-user-select: none !important;
            user-select: none !important;
            -webkit-user-drag: none !important;
            -khtml-user-drag: none !important;
            user-drag: none !important;
            -webkit-touch-callout: none !important;
        }

        /* Prevenir selección en todos los elementos del visor */
        #modalDocumento * {
            -webkit-user-select: none !important;
            -moz-user-select: none !important;
            -ms-user-select: none !important;
            user-select: none !important;
        }

        /* Overlay de protección para el canvas */
        .canvas-protection-overlay {
            cursor: default !important;
        }

        /* BLOQUEO ABSOLUTO DE IMPRESIÓN - Ocultar todo cuando se intenta imprimir */
        @media print {
            /* Ocultar todo el contenido de los documentos protegidos al imprimir */
            #modalDocumento,
            #modalDocumento *,
            #pdfCanvas,
            #documentoPdfContainer,
            #documentoWrapper,
            #pdfViewerContainer,
            #documentoImagenContainer,
            #imgDocumento,
            .modal-backdrop {
                display: none !important;
                visibility: hidden !important;
                opacity: 0 !important;
            }

            /* Mostrar mensaje de bloqueo */
            body::after {
                content: "⚠️ DOCUMENTO PROTEGIDO - LA IMPRESIÓN NO ESTÁ PERMITIDA" !important;
                display: block !important;
                position: fixed !important;
                top: 50% !important;
                left: 50% !important;
                transform: translate(-50%, -50%) !important;
                font-size: 24px !important;
                font-weight: bold !important;
                color: #dc3545 !important;
                text-align: center !important;
                padding: 40px !important;
                border: 3px solid #dc3545 !important;
                background: white !important;
                z-index: 99999 !important;
            }
        }
    </style>

    <script>
        // Protección global del documento para prevenir atajos de teclado
        document.addEventListener('DOMContentLoaded', function() {
            // PDF.js (pdf.mjs) es type=module y corre después del parseo; en DOMContentLoaded ya debe existir window.pdfjsLib
            (function configurarWorkerPdfJs() {
                var workerSrc = '/assets/vendor/libs/pdf-viewer/pdf.worker.mjs';
                function trySet() {
                    if (typeof pdfjsLib !== 'undefined') {
                        pdfjsLib.GlobalWorkerOptions.workerSrc = workerSrc;
                        return true;
                    }
                    return false;
                }
                if (!trySet()) {
                    var intentos = 0;
                    var t = setInterval(function() {
                        if (trySet() || ++intentos > 80) {
                            clearInterval(t);
                        }
                    }, 50);
                }
            })();

            // Prevenir atajos de teclado globales cuando hay un modal abierto
            document.addEventListener('keydown', function(e) {
                const modalDocumento = document.getElementById('modalDocumento');
                const isModalOpen = modalDocumento && modalDocumento.classList.contains('show');

                if (isModalOpen) {
                    // Prevenir Ctrl+S / Cmd+S (Guardar)
                    if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                        e.preventDefault();
                        e.stopPropagation();
                        return false;
                    }
                    // Prevenir Ctrl+P / Cmd+P (Imprimir)
                    if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
                        e.preventDefault();
                        e.stopPropagation();
                        return false;
                    }
                    // Prevenir Ctrl+C / Cmd+C (Copiar)
                    if ((e.ctrlKey || e.metaKey) && e.key === 'c') {
                        e.preventDefault();
                        e.stopPropagation();
                        return false;
                    }
                    // Prevenir Ctrl+A / Cmd+A (Seleccionar todo)
                    if ((e.ctrlKey || e.metaKey) && e.key === 'a') {
                        e.preventDefault();
                        e.stopPropagation();
                        return false;
                    }
                    // Prevenir Ctrl+Shift+S (Guardar como)
                    if ((e.ctrlKey || e.metaKey) && e.shiftKey && e.key === 'S') {
                        e.preventDefault();
                        e.stopPropagation();
                        return false;
                    }
                }
            }, true);

            // BLOQUEO ABSOLUTO DE IMPRESIÓN - Interceptar el evento beforeprint
            window.addEventListener('beforeprint', function(e) {
                const modalDocumento = document.getElementById('modalDocumento');
                const isModalOpen = modalDocumento && modalDocumento.classList.contains('show');

                if (isModalOpen) {
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();

                    // Ocultar todo el contenido antes de imprimir
                    document.body.style.display = 'none';

                    // Mostrar alerta al usuario
                    setTimeout(() => {
                        document.body.style.display = '';
                        Swal.fire({
                            icon: 'warning',
                            title: 'Impresión no permitida',
                            text: 'Este documento es solo para visualización. La impresión está deshabilitada por seguridad.',
                            confirmButtonText: 'Entendido'
                        });
                    }, 100);

                    return false;
                }
            });

            // Bloqueo adicional del evento afterprint
            window.addEventListener('afterprint', function(e) {
                document.body.style.display = '';
            });

            // Aplicar protección cuando se muestra el modal
            const modalDocumento = document.getElementById('modalDocumento');
            if (modalDocumento) {
                modalDocumento.addEventListener('shown.bs.modal', function() {
                    setTimeout(() => {
                        protegerContenedorPDF();
                    }, 100);
                });
            }

            // Navegación de páginas
            const btnPrev = document.getElementById('pdfPrev');
            const btnNext = document.getElementById('pdfNext');
            const btnZoomIn = document.getElementById('pdfZoomIn');
            const btnZoomOut = document.getElementById('pdfZoomOut');

            if (btnPrev) {
                btnPrev.addEventListener('click', async function() {
                    if (currentPage > 1) {
                        currentPage--;
                        await renderizarPaginaPDF(currentPage);
                    }
                });
            }

            if (btnNext) {
                btnNext.addEventListener('click', async function() {
                    if (currentPage < pdfTotalPages) {
                        currentPage++;
                        await renderizarPaginaPDF(currentPage);
                    }
                });
            }

            if (btnZoomIn) {
                btnZoomIn.addEventListener('click', async function() {
                    if (pdfScale < 3.0) {
                        pdfScale += 0.25;
                        await renderizarPaginaPDF(currentPage);
                        // Actualizar indicador de zoom

                        if (zoomLevel) {
                            zoomLevelEl.textContent = Math.round(pdfScale * 100) + '%';
                        }
                    }
                });
            }

            if (btnZoomOut) {
                btnZoomOut.addEventListener('click', async function() {
                    if (pdfScale > 0.5) {
                        pdfScale -= 0.25;
                        await renderizarPaginaPDF(currentPage);
                        // Actualizar indicador de zoom

                        if (zoomLevel) {
                            zoomLevelEl.textContent = Math.round(pdfScale * 100) + '%';
                        }
                    }
                });
            }
        });

        // Limpiar overlay de SweetAlert cuando se cierra cualquier modal
        document.addEventListener('DOMContentLoaded', function() {
            // Observar cuando se cierra cualquier SweetAlert
            const originalClose = Swal.close;
            Swal.close = function() {
                originalClose.call(this);
                setTimeout(() => {
                    document.body.classList.remove('swal2-shown');
                    document.body.style.overflow = '';
                    const swalOverlay = document.querySelector('.swal2-container');
                    if (swalOverlay && !swalOverlay.querySelector('.swal2-popup')) {
                        swalOverlay.remove();
                    }
                }, 100);
            };
        });

        function verificarPDFjs() {
            return typeof pdfjsLib !== 'undefined';
        }

        window.addEventListener('load', function() {
            var diagnostico = diagnosticarPDFjs();
            if (!diagnostico.pdfjsLib) {
                console.error('PDF.js no está disponible: compruebe que /assets/vendor/libs/pdf-viewer/pdf.mjs cargue sin error de red o CSP.');
            } else if (!diagnostico.worker) {
                console.warn('PDF.js cargado pero workerSrc no configurado.');
            }
        });

        // Variables globales para el visor de PDF
        let pdfDoc = null;
        let currentPage = 1;
        let pdfScale = 1.0;
        const PDF_SUPERSAMPLING = 2.0; // Render a mayor resolución y mostrar reducido = texto más nítido (sin cambiar tamaño visual)
        const zoomLevelEl = document.getElementById('pdfZoomLevel');
        let pdfTotalPages = 0;

        // Función de diagnóstico para verificar el estado de PDF.js
        function diagnosticarPDFjs() {
            const diagnostico = {
                pdfjsLib: typeof pdfjsLib !== 'undefined',
                worker: typeof pdfjsLib !== 'undefined' && pdfjsLib.GlobalWorkerOptions && pdfjsLib.GlobalWorkerOptions.workerSrc,
                version: typeof pdfjsLib !== 'undefined' ? (pdfjsLib.version || 'desconocida') : 'no disponible'
            };


            return diagnostico;
        }

        // Exponer función de diagnóstico globalmente para depuración
        window.diagnosticarPDFjs = diagnosticarPDFjs;

        // --- FUNCIÓN PARA FACTURA, FAD_DOC y VALIDACIONES (Código simplificado) ---
        // Variables globales para FACTURA, FAD_DOC y CONTRATO (compartidas)
        let pdfDocFactura = null;
        let pageNumFactura = 1;
        let pageRenderingFactura = false;
        let pageNumPendingFactura = null;
        // Detectar si es móvil para ajustar zoom inicial
        const esMovil = window.innerWidth <= 768;
        let scaleFactura = esMovil ? 0.6 : 1.0; // Zoom inicial: 0.6 para móvil, 1.0 para PC

        async function cargarPDFFactura(url) {
            // Verificar que PDF.js esté cargado y el worker configurado
            if (typeof pdfjsLib === 'undefined') {
                Swal.fire('Error', 'PDF.js no está cargado. Por favor, recarga la página.', 'error');
                return;
            }

            // Configurar el worker ANTES de usar pdfjsLib.getDocument (OBLIGATORIO)
            if (!pdfjsLib.GlobalWorkerOptions.workerSrc) {
                pdfjsLib.GlobalWorkerOptions.workerSrc = '/assets/vendor/libs/pdf-viewer/pdf.worker.mjs';
            }

            // ====== LIMPIAR DOCUMENTO ANTERIOR SI EXISTE ======
            if (pdfDocFactura) {
                try {
                    await pdfDocFactura.destroy();
                } catch (e) {
                    console.warn('Error al destruir documento anterior:', e);
                }
                pdfDocFactura = null;
            }

            const canvas = document.getElementById('pdfCanvas');
            if (!canvas) {
                console.warn('Canvas de PDF no disponible, posiblemente se use otro visor');
                return;
            }
            const ctx = canvas.getContext('2d');

            // 1. Preparar la interfaz
            const visorLegacy = document.getElementById('visorDocumento');
            if (visorLegacy) visorLegacy.style.display = 'none';

            const pdfContainer = document.getElementById('documentoPdfContainer');
            if (!pdfContainer) {
                console.warn('Contenedor de PDF no disponible, posiblemente se use otro visor');
                return;
            }
            pdfContainer.style.display = 'block';

            const pdfControls = document.getElementById('pdfControls');
            if (pdfControls) {
                pdfControls.style.display = 'flex';
                if (typeof actualizarBotonVideosMedia === 'function') actualizarBotonVideosMedia();
                if (typeof actualizarVisibilidadZoomPdfControlesEvidencia === 'function') actualizarVisibilidadZoomPdfControlesEvidencia();
            }

            // Ocultar otros contenedores
            const embedContainer = document.getElementById('visorPdfEmbed');
            if (embedContainer) embedContainer.style.display = 'none';
            const imgContainer = document.getElementById('documentoImagenContainer');
            if (imgContainer) imgContainer.style.display = 'none';

            // Limpiar canvas mientras carga
            ctx.clearRect(0, 0, canvas.width, canvas.height);

            Swal.fire({
                title: 'Cargando documento...',
                didOpen: () => Swal.showLoading()
            });

            try {
                // 2. Cargar el PDF usando fetch (envía cookies/sesión y evita 403)

                let response;
                try {
                    response = await fetch(url, {
                        credentials: 'same-origin',
                        method: 'GET'
                    });
                } catch (fetchError) {
                    console.error('ERROR en fetch:', fetchError);
                    throw new Error('Error al conectar con el servidor: ' + fetchError.message);
                }

                if (!response.ok) {
                    const errorText = await response.text().catch(() => 'No se pudo leer el error');
                    console.error('Respuesta HTTP no OK:', response.status, errorText);
                    throw new Error('Error HTTP ' + response.status + ': ' + response.statusText);
                }

                const contentType = response.headers.get('content-type') || '';

                // Permitir application/octet-stream también (algunos servidores lo usan)
                if (!contentType.includes('application/pdf') && !contentType.includes('application/octet-stream')) {
                    // Intentar leer el contenido para ver qué es
                    const textPreview = await response.clone().text().catch(() => 'No se pudo leer');
                    console.error('Respuesta no es PDF. Primeros 200 caracteres:', textPreview.substring(0, 200));
                    throw new Error('El servidor no devolvió un PDF. Content-Type: ' + contentType);
                }

                // Convertir respuesta a ArrayBuffer
                const buffer = await response.arrayBuffer();

                if (buffer.byteLength === 0) {
                    throw new Error('El archivo recibido está vacío (0 bytes)');
                }

                // 3. Crear el documento desde el ArrayBuffer (NO desde la URL)
                const loadingTask = pdfjsLib.getDocument({
                    data: buffer,
                    verbosity: 0 // Reducir logs de PDF.js
                });

                pdfDocFactura = await loadingTask.promise;

                // 3. Documento cargado con éxito
                const totalPagesSpan = document.getElementById('pdfTotalPages');
                if (totalPagesSpan) totalPagesSpan.textContent = pdfDocFactura.numPages;
                if (typeof actualizarControlesPaginacionPdfEvidencia === 'function') {
                    actualizarControlesPaginacionPdfEvidencia();
                }

                Swal.close();

                // Ajustar zoom inicial: en móvil real calcular escala para que el PDF encaje en el ancho (evita verse mal en OnePlus, iPhone, etc.)
                const esMovilActual = window.innerWidth <= 768;
                if (esMovilActual) {
                    try {
                        const page = await pdfDocFactura.getPage(1);
                        const viewport1 = page.getViewport({ scale: 1 });
                        const container = document.getElementById('documentoPdfContainer') || document.getElementById('pdfViewerContainer');
                        const containerWidth = container ? (container.clientWidth || window.innerWidth - 40) : window.innerWidth - 40;
                        const padding = 40;
                        const scaleToFit = (containerWidth - padding) / viewport1.width;
                        scaleFactura = Math.max(0.5, Math.min(1.2, scaleToFit));
                        if (scaleFactura > 1) scaleFactura = Math.floor(scaleFactura * 4) / 4;
                    } catch (e) {
                        scaleFactura = 0.6;
                    }
                } else {
                    scaleFactura = 1.0;
                }

                // Renderizar página 1
                pageNumFactura = 1;
                await renderPageFactura(pageNumFactura);

                // COMENTADO: Ocultar header del modal para FACTURA, FAD_DOC y VALIDACIONES
                // Ahora los PDFs usan el mismo botón del header que EVIDENCIA
                /*
                const modalElement = document.getElementById('modalDocumento');
                if (modalElement) {
                    const handleModalShown = function() {
                        const modalHeader = modalElement.querySelector('.modal-header');
                        if (modalHeader) {
                            modalHeader.style.display = 'none';
                            const modalBody = document.getElementById('documentoModalBody');
                            if (modalBody) {
                                modalBody.style.height = '100%';
                                modalBody.style.maxHeight = '100%';
                            }
                        }

                        // Crear botón de cerrar flotante (para FACTURA, FAD_DOC y VALIDACIONES)
                        if (!document.getElementById('pdfCloseButtonFACTURA')) {
                            const floatingCloseBtn = document.createElement('button');
                            floatingCloseBtn.id = 'pdfCloseButtonFACTURA';
                            floatingCloseBtn.className = 'btn-close btn-close-white';
                            floatingCloseBtn.setAttribute('data-bs-dismiss', 'modal');
                            floatingCloseBtn.setAttribute('aria-label', 'Cerrar');
                            floatingCloseBtn.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 1055; background-color: #dc3545 !important; border: 4px solid #ffffff !important; border-radius: 50%; width: 55px; height: 55px; padding: 0; display: flex; align-items: center; justify-content: center; cursor: pointer; box-shadow: 0 4px 16px rgba(0,0,0,0.9), 0 0 0 3px rgba(255,255,255,0.4) !important; transition: all 0.2s ease; opacity: 1 !important;';
                            // Asegurar que el icono X sea blanco y visible
                            floatingCloseBtn.innerHTML = '<span style="color: #ffffff; font-size: 24px; font-weight: bold; line-height: 1;">×</span>';
                            // Hover effect para mejor visibilidad
                            floatingCloseBtn.addEventListener('mouseenter', function() {
                                this.style.backgroundColor = '#c82333';
                                this.style.borderColor = '#ffffff';
                                this.style.transform = 'scale(1.2)';
                                this.style.boxShadow = '0 6px 20px rgba(220,53,69,0.8), 0 0 0 4px rgba(255,255,255,0.5)';
                            });
                            floatingCloseBtn.addEventListener('mouseleave', function() {
                                this.style.backgroundColor = '#dc3545';
                                this.style.borderColor = '#ffffff';
                                this.style.transform = 'scale(1)';
                                this.style.boxShadow = '0 4px 16px rgba(0,0,0,0.9), 0 0 0 3px rgba(255,255,255,0.4)';
                            });
                            document.body.appendChild(floatingCloseBtn);
                        }
                    };

                    modalElement.addEventListener('shown.bs.modal', handleModalShown, { once: true });

                    // Restaurar cuando se cierre
                    modalElement.addEventListener('hidden.bs.modal', function() {
                        const btn = document.getElementById('pdfCloseButtonFACTURA');
                        if (btn && btn.parentNode) {
                            btn.parentNode.removeChild(btn);
                        }
                        const modalHeader = modalElement.querySelector('.modal-header');
                        if (modalHeader) {
                            modalHeader.style.display = '';
                        }
                        const modalBody = document.getElementById('documentoModalBody');
                        if (modalBody) {
                            modalBody.style.height = '';
                            modalBody.style.maxHeight = '';
                        }
                    }, { once: true });
                }
                */

                // Mostrar el modal
                const modal = new bootstrap.Modal(document.getElementById('modalDocumento'));
                modal.show();

            } catch (error) {
                console.error('❌ ERROR CRÍTICO en cargarPDFFactura:', error);
                console.error('Tipo de error:', error.name);
                console.error('Mensaje:', error.message);
                console.error('Stack:', error.stack);
                Swal.close();

                // 4. MANEJO DE ERRORES (Sin fallback a iframe)
                let mensaje = 'No se pudo cargar el PDF con el visor seguro.';
                let detalles = '';

                if (error.name === 'MissingPDFException') {
                    mensaje = 'El archivo PDF no existe o la ruta es incorrecta.';
                    detalles = 'Verifica que la URL sea correcta: ' + url;
                } else if (error.name === 'InvalidPDFException') {
                    mensaje = 'El archivo está dañado o no es un PDF válido.';
                    detalles = 'El servidor devolvió datos, pero PDF.js no pudo interpretarlos como PDF.';
                } else if (error.message && error.message.includes('CORS')) {
                    mensaje = 'Bloqueo de seguridad (CORS): El PDF está en otro servidor que no permite acceso externo.';
                    detalles = 'El servidor no permite solicitudes desde este dominio.';
                } else if (error.message && error.message.includes('HTTP')) {
                    mensaje = 'Error al obtener el archivo del servidor.';
                    detalles = error.message;
                } else if (error.message) {
                    mensaje = error.message;
                    detalles = 'Error: ' + error.name;
                }

                Swal.fire({
                    icon: 'error',
                    title: 'Error de carga',
                    html: `
                        <p><strong>${mensaje}</strong></p>
                        <p style="font-size: 0.85rem; color: #666; margin-top: 10px;">${detalles}</p>
                        <p style="font-size: 0.75rem; color: #999; margin-top: 10px;">
                            URL: ${url.substring(0, 100)}${url.length > 100 ? '...' : ''}
                        </p>
                        <p style="font-size: 0.75rem; color: #999;">
                            Revisa la consola (F12) para más detalles.
                        </p>
                    `,
                    width: '600px'
                });
            }
        }

        /* --- FUNCIÓN DE RENDERIZADO PARA FACTURA, FAD_DOC y VALIDACIONES (Dibuja la página) --- */
        async function renderPageFactura(num) {
            if (!pdfDocFactura) {
                console.error('renderPageFactura: pdfDocFactura no está disponible');
                return;
            }
            pageNumFactura = num;
            if (pageRenderingFactura) {
                pageNumPendingFactura = num;
                return;
            }

            pageRenderingFactura = true;

            try {
                // Obtener la página
                const page = await pdfDocFactura.getPage(num);

                const canvas = document.getElementById('pdfCanvas');
                if (!canvas) {
                    console.error('Canvas no encontrado');
                    pageRenderingFactura = false;
                    return;
                }
                const ctx = canvas.getContext('2d');
                const dpr = Math.min(window.devicePixelRatio || 1, 2.5);
                // Calcular dimensiones: escala por DPR + supersampling para texto nítido (PDF_SUPERSAMPLING definido arriba)
                const viewport = page.getViewport({scale: scaleFactura * PDF_SUPERSAMPLING * dpr});
                const displayWidth = viewport.width / (PDF_SUPERSAMPLING * dpr);
                const displayHeight = viewport.height / (PDF_SUPERSAMPLING * dpr);

                canvas.height = viewport.height;
                canvas.width = viewport.width;

                // Obtener contenedores para ajustar scrollbars
                const pdfContainer = document.getElementById('documentoPdfContainer');
                const documentoWrapper = document.getElementById('documentoWrapper');
                const pdfViewerContainer = document.getElementById('pdfViewerContainer');
                const documentoModalBody = document.getElementById('documentoModalBody');

                // Aplicar estilos según el nivel de zoom (tamaño visual en CSS = displayWidth/Height para que se vea nítido)
                if (scaleFactura > 1.0) {
                    // Cuando hay zoom, permitir que el canvas crezca y mostrar scrollbars
                    canvas.style.maxWidth = 'none';
                    canvas.style.width = displayWidth + 'px';
                    canvas.style.height = displayHeight + 'px';

                    // Asegurar que el contenedor principal tenga scrollbars (sobrescribir el !important)
                    if (pdfContainer) {
                        pdfContainer.style.setProperty('overflow', 'auto', 'important');
                        pdfContainer.style.setProperty('overflow-x', 'auto', 'important');
                        pdfContainer.style.setProperty('overflow-y', 'auto', 'important');
                        // Asegurar que el contenedor tenga el tamaño correcto
                        pdfContainer.style.width = '100%';
                        pdfContainer.style.height = '100%';
                    }

                    // Permitir scrollbars en el modal body también
                    if (documentoModalBody) {
                        documentoModalBody.style.setProperty('overflow', 'hidden', 'important');
                        // El scroll debe estar en pdfContainer, no en modalBody
                    }

                    // Ajustar wrapper para permitir scroll pero mantener centrado inicialmente
                    // El wrapper debe ser al menos tan grande como el canvas para que el scroll funcione
                    if (documentoWrapper) {
                        // Mantener centrado horizontalmente pero permitir scroll vertical
                        documentoWrapper.style.alignItems = 'center';
                        documentoWrapper.style.justifyContent = 'center';
                        documentoWrapper.style.minHeight = 'auto';
                        documentoWrapper.style.height = 'auto';
                        documentoWrapper.style.width = 'max-content';
                        documentoWrapper.style.minWidth = '100%';
                        documentoWrapper.style.padding = '20px';
                        documentoWrapper.style.position = 'relative';
                    }

                    // Centrar el scroll inicialmente después de un pequeño delay
                    setTimeout(() => {
                        if (pdfContainer && canvas) {
                            const scrollLeft = (displayWidth - pdfContainer.clientWidth) / 2;
                            const scrollTop = (displayHeight - pdfContainer.clientHeight) / 2;
                            if (displayWidth > pdfContainer.clientWidth) {
                                pdfContainer.scrollLeft = Math.max(0, scrollLeft);
                            }
                            if (displayHeight > pdfContainer.clientHeight) {
                                pdfContainer.scrollTop = Math.max(0, scrollTop);
                            }
                        }
                    }, 150);

                    // Ajustar viewer container - debe crecer con el contenido
                    if (pdfViewerContainer) {
                        pdfViewerContainer.style.maxWidth = 'none';
                        pdfViewerContainer.style.width = 'auto';
                        pdfViewerContainer.style.height = 'auto';
                    }
                } else {
                    // Cuando está en 100% o menos, centrar y ajustar al contenedor (tamaño visual para nitidez)
                    canvas.style.maxWidth = '100%';
                    canvas.style.width = displayWidth + 'px';
                    canvas.style.height = displayHeight + 'px';

                    // Mantener scrollbars por si acaso
                    if (pdfContainer) {
                        pdfContainer.style.setProperty('overflow', 'auto', 'important');
                    }

                    // Centrar el contenido
                    if (documentoWrapper) {
                        documentoWrapper.style.alignItems = 'center';
                        documentoWrapper.style.justifyContent = 'center';
                        documentoWrapper.style.minHeight = '100%';
                        documentoWrapper.style.height = '';
                        documentoWrapper.style.width = '100%';
                    }

                    // Ajustar viewer container
                    if (pdfViewerContainer) {
                        pdfViewerContainer.style.maxWidth = '100%';
                        pdfViewerContainer.style.width = '';
                    }
                }

                // Rellenar fondo blanco para que las páginas no se vean transparentes (sobre todo en dark mode)
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, viewport.width, viewport.height);

                // Renderizar
                const renderContext = {
                    canvasContext: ctx,
                    viewport: viewport
                };

                const renderTask = page.render(renderContext);

                // Esperar a que termine de dibujar
                await renderTask.promise;

                // Forzar recálculo de scrollbars después del renderizado
                if (scaleFactura > 1.0 && pdfContainer) {
                    setTimeout(() => {
                        const containerWidth = pdfContainer.clientWidth;
                        const containerHeight = pdfContainer.clientHeight;
                        const contentWidth = displayWidth + 40;
                        const contentHeight = displayHeight + 40;


                        // Si el contenido es más grande, asegurar que los scrollbars estén visibles
                        if (contentWidth > containerWidth || contentHeight > containerHeight) {
                            pdfContainer.style.setProperty('overflow', 'auto', 'important');
                            pdfContainer.style.setProperty('overflow-x', 'auto', 'important');
                            pdfContainer.style.setProperty('overflow-y', 'auto', 'important');
                        }
                    }, 100);
                }

                pageRenderingFactura = false;

                // Contador de página (EVIDENCIA: siempre 1/1 en Documentación)
                if (typeof actualizarControlesPaginacionPdfEvidencia === 'function') {
                    actualizarControlesPaginacionPdfEvidencia();
                } else {
                    const currentPageSpan = document.getElementById('pdfCurrentPage');
                    if (currentPageSpan) currentPageSpan.textContent = num;
                }

                // Actualizar zoom level
                const zoomLevel = document.getElementById('pdfZoomLevel');
                if (zoomLevel) zoomLevel.textContent = Math.round(scaleFactura * 100) + '%';

                // Actualizar overlay de marcas de agua con el tamaño visual del canvas
                const watermark = document.getElementById('pdfWatermark');
                if (watermark) {
                    watermark.style.width = displayWidth + 'px';
                    watermark.style.height = displayHeight + 'px';
                    watermark.style.position = 'absolute';
                    watermark.style.top = '0';
                    watermark.style.left = '0';
                    watermark.style.zIndex = '10';
                    watermark.style.pointerEvents = 'none';
                    watermark.style.overflow = 'visible';
                    watermark.style.visibility = 'visible';
                    watermark.style.opacity = '1';
                    watermark.style.display = 'block';
                    // Marcar este overlay como que requiere marcas de agua "SIN VALOR"
                    // SOLO para FACTURA, FAD_DOC y VALIDACIONES
                    watermark.setAttribute('data-marcas-sin-valor', 'true');
                }

                // Crear marcas de agua "SIN VALOR" en TODO el modal y en el overlay del canvas (FACTURA, FAD_DOC, VALIDACIONES, EVIDENCIA)
                if (typeof crearMarcasAguaModalPDF === 'function') {
                    setTimeout(() => {
                        crearMarcasAguaModalPDF();
                    }, 200);
                }
                if (typeof crearMarcasAgua === 'function') {
                    setTimeout(() => {
                        crearMarcasAgua();
                    }, 250);
                }
                if (typeof actualizarBotonVideosMedia === 'function') actualizarBotonVideosMedia();

                // Si había una página en espera, dibujarla ahora
                if (pageNumPendingFactura !== null) {
                    const nextPage = pageNumPendingFactura;
                    pageNumPendingFactura = null;
                    renderPageFactura(nextPage);
                }
            } catch (error) {
                console.error('❌ Error al renderizar página', num, ':', error);
                pageRenderingFactura = false;
                Swal.fire({
                    icon: 'error',
                    title: 'Error al renderizar',
                    text: 'No se pudo mostrar la página ' + num + ': ' + error.message,
                    timer: 3000
                });
            }
        }

        /* --- FUNCIONES DE CONTROL PARA FACTURA, FAD_DOC y VALIDACIONES (Botones) --- */
        function onPrevPageFactura() {
            if (typeof esModalDocumentoEvidencia === 'function' && esModalDocumentoEvidencia()) return;
            if (!pdfDocFactura || pageNumFactura <= 1) return;
            pageNumFactura--;
            renderPageFactura(pageNumFactura);
        }

        function onNextPageFactura() {
            if (typeof esModalDocumentoEvidencia === 'function' && esModalDocumentoEvidencia()) return;
            if (!pdfDocFactura || pageNumFactura >= pdfDocFactura.numPages) return;
            pageNumFactura++;
            renderPageFactura(pageNumFactura);
        }

        // Conectar botones para FACTURA, FAD_DOC y VALIDACIONES cuando el DOM esté listo
        document.addEventListener('DOMContentLoaded', function() {
            const btnPrev = document.getElementById('pdfPrev');
            const btnNext = document.getElementById('pdfNext');
            const btnZoomIn = document.getElementById('pdfZoomIn');
            const btnZoomOut = document.getElementById('pdfZoomOut');

            // Guardar los listeners originales si existen
            // Para FACTURA, FAD_DOC y VALIDACIONES, usaremos funciones específicas
            if (btnPrev) {
                // Remover listeners anteriores si existen
                const newPrev = btnPrev.cloneNode(true);
                btnPrev.parentNode.replaceChild(newPrev, btnPrev);
                newPrev.addEventListener('click', function() {
                    // Si es FACTURA, FAD_DOC o VALIDACIONES, usar función específica
                    if (pdfDocFactura) {
                        onPrevPageFactura();
                    } else {
                        // Para otros documentos, usar la función original
                        if (currentPage > 1) {
                            currentPage--;
                            renderizarPaginaPDF(currentPage);
                        }
                    }
                });
            }

            if (btnNext) {
                const newNext = btnNext.cloneNode(true);
                btnNext.parentNode.replaceChild(newNext, btnNext);
                newNext.addEventListener('click', function() {
                    if (pdfDocFactura) {
                        onNextPageFactura();
                    } else {
                        if (currentPage < pdfTotalPages) {
                            currentPage++;
                            renderizarPaginaPDF(currentPage);
                        }
                    }
                });
            }

            if (btnZoomIn) {
                const newZoomIn = btnZoomIn.cloneNode(true);
                btnZoomIn.parentNode.replaceChild(newZoomIn, btnZoomIn);
                newZoomIn.addEventListener('click', async function() {
                    if (pdfDocFactura) {
                        // Para FACTURA, FAD_DOC y VALIDACIONES
                        // Ajustar límite máximo según dispositivo
                        const esMovil = window.innerWidth <= 768;
                        const maxZoom = esMovil ? 2.0 : 3.0;
                        if (scaleFactura < maxZoom) {
                            scaleFactura += 0.25;

                            const zoomLevel = document.getElementById('pdfZoomLevel');
                            if (zoomLevel) {
                                zoomLevel.textContent = Math.round(scaleFactura * 100) + '%';
                            }

                            await renderPageFactura(pageNumFactura);
                        } else {
                        }
                    } else {
                        // Para otros documentos
                        if (pdfScale < 3.0) {
                            pdfScale += 0.25;
                            renderizarPaginaPDF(currentPage);

                            const zoomLevelEl = document.getElementById('pdfZoomLevel');
                            if (zoomLevelEl) zoomLevelEl.textContent = Math.round(pdfScale * 100) + '%';
                        }
                    }
                });
            }

            if (btnZoomOut) {
                const newZoomOut = btnZoomOut.cloneNode(true);
                btnZoomOut.parentNode.replaceChild(newZoomOut, btnZoomOut);
                newZoomOut.addEventListener('click', async function() {
                    if (pdfDocFactura) {
                        // Para FACTURA, FAD_DOC y VALIDACIONES
                        // Ajustar límite mínimo según dispositivo
                        const esMovil = window.innerWidth <= 768;
                        const minZoom = esMovil ? 0.4 : 0.5;
                        if (scaleFactura > minZoom) {
                            scaleFactura -= 0.25;

                            const zoomLevel = document.getElementById('pdfZoomLevel');
                            if (zoomLevel) {
                                zoomLevel.textContent = Math.round(scaleFactura * 100) + '%';
                            }

                            await renderPageFactura(pageNumFactura);
                        } else {
                        }
                    } else {
                        // Para otros documentos
                        if (pdfScale > 0.5) {
                            pdfScale -= 0.25;
                            renderizarPaginaPDF(currentPage);

                            const zoomLevelEl = document.getElementById('pdfZoomLevel');
                            if (zoomLevelEl) zoomLevelEl.textContent = Math.round(pdfScale * 100) + '%';
                        }
                    }
                });
            }

            const pdfVideosBtn = document.getElementById('pdfVideosBtn');
            if (pdfVideosBtn) {
                pdfVideosBtn.addEventListener('click', function() {
                    const idCredito = typeof idCreditoDocumentoActual !== 'undefined' ? idCreditoDocumentoActual : null;
                    const pagina = typeof pageNumFactura !== 'undefined' ? pageNumFactura : 1;
                    if (!idCredito) return;
                    const body = document.getElementById('modalVideosPDFBody');
                    const modalEl = document.getElementById('modalVideosPDF');
                    if (body) body.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary mb-2" role="status"><span class="visually-hidden">Cargando...</span></div><p class="text-muted mb-0">Cargando videos, por favor espere...</p></div>';
                    const modal = modalEl ? new bootstrap.Modal(modalEl) : null;
                    if (modal) modal.show();
                    fetch('/estadocuenta/extraerVideosDocumento', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ idCredito: idCredito, pagina: pagina })
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (!body) return;
                        if (!data || !data.success) {
                            body.innerHTML = '<p class="text-danger">' + (data && data.mensaje ? data.mensaje : 'Error al extraer') + '</p>';
                            return;
                        }
                        const videos = data.videos || [];
                        if (videos.length === 0) {
                            body.innerHTML = '<p class="text-muted">No hay videos o audio en esta página.</p>';
                            return;
                        }
                        const puedeDescargar = typeof window.tienePermisoControlFAD_DOC !== 'undefined' && window.tienePermisoControlFAD_DOC;
                        const noDescargarAttr = ' controlsList="nodownload" oncontextmenu="return false;" ';
                        let html = '';
                        videos.forEach(function(v) {
                            const url = v.url || '';
                            const nombre = v.nombre || 'Media';
                            const ext = (nombre.split('.').pop() || '').toLowerCase();
                            const esAudio = ['mp3','wav','m4a','ogg'].indexOf(ext) !== -1;
                            if (esAudio) {
                                html += '<div class="mb-4"><label class="form-label fw-semibold">' + nombre + '</label><audio controls class="w-100" ' + noDescargarAttr + ' src="' + url + '"></audio>';
                            } else {
                                html += '<div class="mb-4"><label class="form-label fw-semibold">' + nombre + '</label><video controls class="w-100" style="max-height: 400px;" ' + noDescargarAttr + ' src="' + url + '"></video>';
                            }
                            if (puedeDescargar) {
                                const urlDescarga = url + (url.indexOf('?') !== -1 ? '&' : '?') + 'descargar=1';
                                html += '<div class="mt-1"><a href="' + urlDescarga + '" class="btn btn-sm btn-outline-secondary" download target="_blank"><i class="fa fa-download me-1"></i>Descargar</a></div>';
                            }
                            html += '</div>';
                        });
                        body.innerHTML = html;
                    })
                    .catch(function() {
                        if (body) body.innerHTML = '<p class="text-danger">Error de conexión.</p>';
                    });
                });
            }
        });

        // Función para cargar y mostrar un PDF (para otros documentos, no FACTURA)
        // useIframeFallback: si es false, no intentará usar iframe como fallback (por defecto true para compatibilidad)
        async function cargarPDFConPDFjs(url, useIframeFallback = true) {
            try {
                // Verificar que PDF.js esté cargado
                if (typeof pdfjsLib === 'undefined') {
                    console.error('PDF.js no está disponible');
                    throw new Error('PDF.js no está cargado. Por favor, recarga la página. Si el problema persiste, verifique su conexión a internet.');
                }

                // Verificar que el worker esté configurado
                if (!pdfjsLib.GlobalWorkerOptions.workerSrc) {
                    console.warn('Worker de PDF.js no configurado, configurando ahora...');
                    pdfjsLib.GlobalWorkerOptions.workerSrc = '/assets/vendor/libs/pdf-viewer/pdf.worker.mjs';
                }

                // ====== LIMPIAR DOCUMENTO ANTERIOR SI EXISTE ======
                if (pdfDoc) {
                    try {
                        await pdfDoc.destroy();
                    } catch (e) {
                        console.warn('Error al destruir documento anterior:', e);
                    }
                    pdfDoc = null;
                }

                const pdfContainer = document.getElementById('documentoPdfContainer');
                const pdfCanvas = document.getElementById('pdfCanvas');
                const pdfControls = document.getElementById('pdfControls');

                if (!pdfContainer || !pdfCanvas) {
                    console.error('Elementos del visor PDF no encontrados');
                    throw new Error('Elementos del visor PDF no encontrados en el DOM');
                }

                // Mostrar contenedor
                pdfContainer.style.display = 'block';
                if (pdfControls) {
                    pdfControls.style.display = 'flex';
                    pdfControls.style.visibility = 'visible';
                    pdfControls.style.opacity = '1';
                    if (typeof actualizarBotonVideosMedia === 'function') actualizarBotonVideosMedia();
                    if (typeof actualizarVisibilidadZoomPdfControlesEvidencia === 'function') actualizarVisibilidadZoomPdfControlesEvidencia();
                }

                // Los controles de zoom ya están en el HTML y se mostrarán automáticamente
                // No necesitamos hacer nada adicional aquí

                // Mostrar loading
                Swal.fire({
                    title: 'Cargando PDF...',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });


                // Validar que la URL no esté vacía
                if (!url || url.trim() === '') {
                    throw new Error('La URL del PDF está vacía o no es válida.');
                }

                // Las URLs relativas (que empiezan con /) son válidas para fetch
                // No necesitamos validar con new URL() porque fetch las maneja correctamente
                // fetch() puede manejar tanto URLs absolutas como relativas

                // Cargar el PDF como blob para evitar descarga automática
                // Esto previene que el navegador intente descargar el archivo
                let response;
                try {
                    response = await fetch(url, {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/pdf'
                        },
                        credentials: 'same-origin' // Incluir cookies para autenticación
                    });
                } catch (fetchError) {
                    console.error('Error en fetch:', fetchError);
                    console.error('Detalles del error de fetch:', {
                        name: fetchError.name,
                        message: fetchError.message,
                        stack: fetchError.stack
                    });

                    // Detectar problemas específicos
                    if (fetchError.name === 'TypeError' && fetchError.message.includes('Failed to fetch')) {
                        // Podría ser CORS, red, o servidor inaccesible
                        // Intentar verificar si es un problema de CORS probando la URL
                        console.warn('Error de conexión detectado. Verificando si es problema de CORS...');

                        // Mostrar diagnóstico completo
                        diagnosticarPDFjs();

                        const errorMsg = 'No se pudo conectar con el servidor. ' +
                            'Posibles causas: ' +
                            '1) Problema de CORS (Cross-Origin Resource Sharing) - El servidor no permite solicitudes desde este dominio ' +
                            '2) El servidor no está accesible o está caído ' +
                            '3) Problema de conexión a internet ' +
                            '4) La URL requiere autenticación. ' +
                            'Verifique la consola del navegador (F12) para más detalles. ' +
                            'También puede ejecutar: window.diagnosticarPDFjs() en la consola.';
                        throw new Error(errorMsg);
                    }
                    throw new Error('Error al obtener el archivo: ' + fetchError.message);
                }

                if (!response.ok) {
                    if (response.status === 404) {
                        throw new Error('El archivo PDF no se encontró en el servidor (Error 404).');
                    } else if (response.status === 403) {
                        throw new Error('No tiene permisos para acceder a este archivo (Error 403).');
                    } else if (response.status === 500) {
                        throw new Error('Error del servidor al procesar la solicitud (Error 500).');
                    }
                    throw new Error(`Error HTTP ${response.status}: ${response.statusText}`);
                }

                const contentType = response.headers.get('content-type');

                const blob = await response.blob();

                if (blob.size === 0) {
                    throw new Error('El archivo recibido está vacío.');
                }

                // Verificar que sea un PDF - si el servidor devuelve HTML, hay un problema
                if (contentType && contentType.includes('text/html')) {
                    // El servidor está devolviendo HTML en lugar de PDF
                    // Intentar leer el HTML para ver qué error hay
                    const text = await blob.text();
                    console.error('El servidor devolvió HTML en lugar de PDF. Contenido:', text.substring(0, 500));
                    throw new Error('El servidor devolvió HTML en lugar de PDF. Verifique que la URL sea correcta y que el archivo exista.');
                }

                if (contentType && !contentType.includes('application/pdf') && !contentType.includes('application/octet-stream')) {
                    console.warn('Advertencia: El Content-Type no es application/pdf:', contentType);
                    // Aún así intentar cargarlo, puede ser un PDF con Content-Type incorrecto
                }

                // Convertir blob a ArrayBuffer para PDF.js
                const arrayBuffer = await blob.arrayBuffer();

                // Cargar el PDF desde el ArrayBuffer
                const loadingTask = pdfjsLib.getDocument({
                    data: arrayBuffer,
                    // Agregar parámetros para mejorar compatibilidad
                    disableAutoFetch: false,
                    disableStream: false
                });

                // LIMPIAR INMEDIATAMENTE el atributo de marcas "SIN VALOR" ANTES de cargar
                // Solo INE tiene sus propias marcas de agua y NO debe usar "SIN VALOR"
                // EVIDENCIA puede usar marcas de PDFs
                const watermark = document.getElementById('pdfWatermark');
                const modalTitle = document.querySelector('#modalDocumento .modal-title');
                const tituloTexto = modalTitle ? modalTitle.textContent.trim() : '';
                const esINE = tituloTexto.includes('INE') || tituloTexto === 'INE';

                if (watermark && esINE) {
                    watermark.removeAttribute('data-marcas-sin-valor');
                }

                pdfDoc = await loadingTask.promise;

                // Asegurar que el atributo esté removido después de cargar también (solo para INE)
                if (watermark && esINE) {
                    watermark.removeAttribute('data-marcas-sin-valor');
                }

                pdfTotalPages = pdfDoc.numPages;
                currentPage = 1;

                // Actualizar información de páginas
                const currentPageSpan = document.getElementById('pdfCurrentPage');
                const totalPagesSpan = document.getElementById('pdfTotalPages');
                if (currentPageSpan) currentPageSpan.textContent = currentPage;
                if (totalPagesSpan) totalPagesSpan.textContent = pdfTotalPages;

                // Actualizar indicador de zoom

                if (zoomLevel) {
                    zoomLevelEl.textContent = Math.round(pdfScale * 100) + '%';
                }

                // Renderizar primera página
                await renderizarPaginaPDF(currentPage);

                // Cerrar loading
                Swal.close();

                // Mostrar modal de documento
                const modalElement = document.getElementById('modalDocumento');
                if (!modalElement) {
                    throw new Error('No se encontró el modal de documento');
                }

                const modal = new bootstrap.Modal(modalElement);

                // NO ocultar header del modal para INE/EVIDENCIA (solo FACTURA/FAD_DOC/VALIDACIONES lo ocultan)
                // INE y EVIDENCIA mantienen el header visible y no necesitan botón flotante
                const handleModalShown = function() {
                    // No hacer nada - INE y EVIDENCIA mantienen el header visible
                    // El header solo se oculta en cargarPDFFactura para FACTURA/FAD_DOC/VALIDACIONES
                    // No crear botón flotante para INE/EVIDENCIA
                };

                modalElement.addEventListener('shown.bs.modal', handleModalShown, { once: true });

                // Restaurar cuando se cierre
                modalElement.addEventListener('hidden.bs.modal', function() {
                    const btn = document.getElementById('pdfCloseButtonFACTURA');
                    if (btn && btn.parentNode) {
                        btn.parentNode.removeChild(btn);
                    }
                    const modalHeader = modalElement.querySelector('.modal-header');
                    if (modalHeader) {
                        modalHeader.style.display = '';
                    }
                    const modalBody = document.getElementById('documentoModalBody');
                    if (modalBody) {
                        modalBody.style.height = '';
                        modalBody.style.maxHeight = '';
                    }
                }, { once: true });

                modal.show();

                // Crear marcas de agua después de renderizar
                setTimeout(() => {
                    if (typeof crearMarcasAgua === 'function') {
                        crearMarcasAgua();
                    }
                    const pdfCanvas = document.getElementById('pdfCanvas');
                    if (pdfCanvas && typeof desactivarDescargaImagen === 'function') {
                        desactivarDescargaImagen(pdfCanvas);
                    }
                    actualizarBotonVideosMedia();
                }, 300);

            } catch (error) {
                console.error('Error cargando PDF con PDF.js:', error);
                console.error('Detalles del error:', {
                    name: error.name,
                    message: error.message,
                    stack: error.stack
                });
                Swal.close();

                // Solo usar iframe como fallback si useIframeFallback es true
                if (useIframeFallback) {
                    // Intentar cargar con iframe directamente (sin Google Viewer para evitar el botón)
                    const pdfContainer = document.getElementById('documentoPdfContainer');
                    const pdfControls = document.getElementById('pdfControls');

                    if (pdfContainer) {
                        // Ocultar controles de PDF.js
                        if (pdfControls) {
                            pdfControls.style.display = 'none';
                        }

                        // Limpiar contenedor
                        pdfContainer.innerHTML = '';

                        // Crear iframe directamente con el PDF
                        const iframe = document.createElement('iframe');
                        iframe.src = url;
                        iframe.style.width = '100%';
                        iframe.style.height = '100%';
                        iframe.style.border = '0';
                        iframe.setAttribute('type', 'application/pdf');

                        const wrapper = document.createElement('div');
                        wrapper.style.width = '100%';
                        wrapper.style.height = '100%';
                        wrapper.style.display = 'flex';
                        wrapper.style.alignItems = 'center';
                        wrapper.style.justifyContent = 'center';
                        wrapper.style.position = 'relative';
                        wrapper.appendChild(iframe);

                        pdfContainer.appendChild(wrapper);
                        pdfContainer.style.display = 'block';

                        // Mostrar modal
                        const modal = new bootstrap.Modal(document.getElementById('modalDocumento'));
                        modal.show();
                    } else {
                        Swal.fire({
                            title: 'Error al cargar PDF',
                            text: 'No se pudo cargar el PDF. Verifique que el archivo exista.',
                            icon: 'error',
                            didClose: () => {
                                // Limpiar overlay cuando se cierra
                                document.body.classList.remove('swal2-shown');
                                document.body.style.overflow = '';
                                const swalOverlay = document.querySelector('.swal2-container');
                                if (swalOverlay) {
                                    swalOverlay.remove();
                                }
                            }
                        });
                    }
                } else {
                    // No usar iframe como fallback - mostrar error directamente con más detalles
                    let errorMessage = 'No se pudo cargar el PDF con PDF.js.';

                    if (error.message) {
                        errorMessage = error.message;
                    } else if (error.name === 'InvalidPDFException') {
                        errorMessage = 'El archivo no es un PDF válido o está corrupto.';
                    } else if (error.name === 'MissingPDFException') {
                        errorMessage = 'El archivo PDF no se encontró o está vacío.';
                    } else if (error.name === 'UnexpectedResponseException') {
                        errorMessage = 'El servidor respondió con un formato inesperado.';
                    } else if (error.message && error.message.includes('HTTP')) {
                        errorMessage = error.message;
                    }

                    Swal.fire({
                        title: 'Error al cargar PDF',
                        html: `
                            <p>${errorMessage}</p>
                            <p style="font-size: 0.85rem; color: #666; margin-top: 10px;">
                                <strong>URL:</strong> ${url.substring(0, 80)}${url.length > 80 ? '...' : ''}
                            </p>
                            <p style="font-size: 0.75rem; color: #999; margin-top: 5px;">
                                Revise la consola del navegador (F12) para más detalles.
                            </p>
                        `,
                        icon: 'error',
                        width: '600px',
                        didClose: () => {
                            // Limpiar overlay cuando se cierra
                            document.body.classList.remove('swal2-shown');
                            document.body.style.overflow = '';
                            const swalOverlay = document.querySelector('.swal2-container');
                            if (swalOverlay) {
                                swalOverlay.remove();
                            }
                        }
                    });
                }
            }
        }

        // Función para renderizar una página del PDF
        async function renderizarPaginaPDF(pageNum) {
            if (!pdfDoc) return;

            try {
                const pdfCanvas = document.getElementById('pdfCanvas');
                const pdfViewerContainer = document.getElementById('pdfViewerContainer');
                const documentoWrapper = document.getElementById('documentoWrapper');
                const page = await pdfDoc.getPage(pageNum);
                const dpr = Math.min(window.devicePixelRatio || 1, 2.5);
                const viewport = page.getViewport({ scale: pdfScale * PDF_SUPERSAMPLING * dpr });
                const displayWidth = viewport.width / (PDF_SUPERSAMPLING * dpr);
                const displayHeight = viewport.height / (PDF_SUPERSAMPLING * dpr);

                pdfCanvas.height = viewport.height;
                pdfCanvas.width = viewport.width;

                if (pdfScale > 1.0) {
                    pdfCanvas.style.maxWidth = 'none';
                    pdfCanvas.style.width = displayWidth + 'px';
                    pdfCanvas.style.height = displayHeight + 'px';
                    if (pdfViewerContainer) {
                        pdfViewerContainer.style.maxWidth = 'none';
                    }
                    // Ajustar el wrapper para que permita el crecimiento
                    if (documentoWrapper) {
                        // Mantener centrado horizontalmente pero permitir scroll vertical
                        documentoWrapper.style.alignItems = 'flex-start';
                        documentoWrapper.style.justifyContent = 'flex-start';
                        documentoWrapper.style.minHeight = 'auto';
                        documentoWrapper.style.height = 'auto';
                        documentoWrapper.style.width = 'max-content';
                        documentoWrapper.style.minWidth = '100%';
                        documentoWrapper.style.padding = '20px';
                        documentoWrapper.style.position = 'relative';
                    }

                    setTimeout(() => {
                        if (pdfContainer && pdfCanvas) {
                            const scrollLeft = (displayWidth - pdfContainer.clientWidth) / 2;
                            const scrollTop = (displayHeight - pdfContainer.clientHeight) / 2;
                            if (displayWidth > pdfContainer.clientWidth) {
                                pdfContainer.scrollLeft = Math.max(0, scrollLeft);
                            }
                            if (displayHeight > pdfContainer.clientHeight) {
                                pdfContainer.scrollTop = Math.max(0, scrollTop);
                            }
                        }
                    }, 150);

                    if (pdfViewerContainer) {
                        pdfViewerContainer.style.maxWidth = 'none';
                        pdfViewerContainer.style.width = 'auto';
                        pdfViewerContainer.style.height = 'auto';
                    }
                } else {
                    pdfCanvas.style.maxWidth = '100%';
                    pdfCanvas.style.width = displayWidth + 'px';
                    pdfCanvas.style.height = displayHeight + 'px';
                    if (pdfViewerContainer) {
                        pdfViewerContainer.style.maxWidth = '100%';
                    }
                    // Restaurar el wrapper a su estado original
                    if (documentoWrapper) {
                        documentoWrapper.style.alignItems = 'center';
                        documentoWrapper.style.justifyContent = 'center';
                        documentoWrapper.style.minHeight = '100%';
                        documentoWrapper.style.height = '';
                        documentoWrapper.style.width = '100%';
                    }

                    // Ajustar viewer container
                    if (pdfViewerContainer) {
                        pdfViewerContainer.style.maxWidth = '100%';
                        pdfViewerContainer.style.width = '';
                    }
                }

                // Actualizar indicador de zoom

                if (zoomLevel) {
                    zoomLevelEl.textContent = Math.round(pdfScale * 100) + '%';
                }

                const ctx = pdfCanvas.getContext('2d');
                // Rellenar fondo blanco para que las páginas no se vean transparentes (sobre todo en dark mode)
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, viewport.width, viewport.height);

                // Renderizar
                const renderContext = {
                    canvasContext: ctx,
                    viewport: viewport
                };

                await page.render(renderContext).promise;

                // Actualizar información de página
                const currentPageSpan = document.getElementById('pdfCurrentPage');
                if (currentPageSpan) currentPageSpan.textContent = pageNum;

                // Actualizar zoom

                if (zoomLevel) zoomLevelEl.textContent = Math.round(pdfScale * 100) + '%';

                // Actualizar marcas de agua (tamaño visual del canvas)
                const watermark = document.getElementById('pdfWatermark');
                if (watermark) {
                    watermark.style.width = displayWidth + 'px';
                    watermark.style.height = displayHeight + 'px';
                }

                // Recrear marcas de agua después de que el canvas se renderice
                setTimeout(() => {
                    if (typeof crearMarcasAgua === 'function') {
                        crearMarcasAgua();
                    }
                    if (pdfCanvas && typeof desactivarDescargaImagen === 'function') {
                        desactivarDescargaImagen(pdfCanvas);
                    }
                }, 100);

                setTimeout(() => {
                    if (typeof crearMarcasAgua === 'function') {
                        crearMarcasAgua();
                    }
                    if (typeof desactivarDescargaImagen === 'function' && pdfCanvas) {
                        desactivarDescargaImagen(pdfCanvas);
                    }
                }, 200);

            } catch (error) {
                console.error('Error renderizando página:', error);
            }
        }

    </script>

<script>
(function(){
    var el=document.getElementById('docEasterTrigger');
    if(!el)return;
    var timer=null;
    function show(){
        var wrap=document.createElement('div');
        wrap.className='doc-easter-wrap';
        for(var i=0;i<30;i++){
            var p=document.createElement('div');
            p.className='doc-easter-paper';
            p.style.left=(5+Math.random()*90)+'%';
            p.style.width=(6+Math.random()*10)+'px';
            p.style.height=(12+Math.random()*16)+'px';
            p.style.animation='docEasterFloat '+(2.5+Math.random()*1.5)+'s ease-out '+(Math.random()*0.4)+'s forwards';
            wrap.appendChild(p);
        }
        document.body.appendChild(wrap);
        var t=document.createElement('div');
        t.className='doc-easter-toast';
        t.innerHTML='<span class="doc-easter-emoji">\uD83D\uDCCB</span> \u00A1Todo documentado, espartano!';
        document.body.appendChild(t);
        var animDuration=2600;
        try{
            var a=new Audio('/assets/audio/doc_ready.wav');
            a.volume=0.5;
            a.loop=true;
            a.play().catch(function(){var b=new Audio('/assets/audio/ring2.mp3');b.volume=0.5;b.play().catch(function(){});});
            setTimeout(function(){a.pause();a.currentTime=0;},animDuration);
        }catch(e){}
        setTimeout(function(){t.style.animation='docEasterOut .35s ease forwards';setTimeout(function(){if(t.parentNode)t.parentNode.removeChild(t);if(wrap.parentNode)wrap.parentNode.removeChild(wrap);},350);},animDuration);
    }
    function start(){timer=setTimeout(show,700);}
    function cancel(){if(timer){clearTimeout(timer);timer=null}}
    el.addEventListener('mousedown',start);
    el.addEventListener('mouseup',cancel);
    el.addEventListener('mouseleave',cancel);
    el.addEventListener('touchstart',function(e){e.preventDefault();start();});
    el.addEventListener('touchend',function(e){e.preventDefault();cancel();});
    el.addEventListener('touchcancel',cancel);
})();
</script>

</div>
