/* Medidores operativos derivados exclusivamente de datos existentes del módulo. */
(function (window, document) {
    'use strict';
    var campaignSuccessChart = null;

    function safe(value) {
        return window.ReclutamientoUI ? window.ReclutamientoUI.escapeHtml(value) : String(value || '');
    }

    function countBy(items, field) {
        return items.reduce(function (result, item) {
            var label = item[field] || 'Sin especificar';
            result[label] = (result[label] || 0) + 1;
            return result;
        }, {});
    }

    function countCampaignChannels(campaigns) {
        var names = { facebook: 'Facebook', instagram: 'Instagram', whatsapp: 'WhatsApp', x: 'X', tiktok: 'TikTok', linkedin: 'LinkedIn' };
        return campaigns.reduce(function (result, campaign) {
            var raw = String(campaign.channel || '').trim();
            var channels = raw ? raw.split(/[,|/]+/) : ['Sin especificar'];
            channels.forEach(function (channel) {
                var clean = channel.trim().replace(/\s+/g, ' ');
                if (!clean) return;
                var label = names[clean.toLowerCase()] || clean;
                result[label] = (result[label] || 0) + 1;
            });
            return result;
        }, {});
    }

    function renderBars(targetId, values, empty) {
        var target = document.getElementById(targetId);
        if (!target) return;
        var rows = Object.keys(values).map(function (label) { return { label: label, value: values[label] }; });
        var max = Math.max.apply(Math, [1].concat(rows.map(function (item) { return item.value; })));
        target.innerHTML = rows.length
            ? rows.map(function (item) {
                return '<div class="d-flex align-items-center gap-2 mb-3"><div class="small text-truncate recruitment-insight-label">' + safe(item.label) + '</div><div class="progress flex-grow-1" role="progressbar" aria-label="' + safe(item.label) + '" aria-valuenow="' + item.value + '" aria-valuemin="0" aria-valuemax="' + max + '"><div class="progress-bar" style="width:' + ((item.value / max) * 100) + '%"></div></div><strong class="small text-nowrap">' + item.value + '</strong></div>';
            }).join('')
            : '<p class="text-muted mb-0">' + safe(empty || 'Sin datos disponibles.') + '</p>';
    }

    /* Distribución circular, equivalente a los indicadores de Estadísticas. */
    function renderCampaignChannels(targetId, values, empty) {
        var target = document.getElementById(targetId);
        if (!target) return;
        var palette = ['#305b84', '#26765f', '#b7791f', '#6b5b95', '#0f766e', '#a55353'];
        var rows = Object.keys(values).map(function (label) {
            return { label: label, value: Number(values[label]) || 0 };
        }).sort(function (left, right) { return right.value - left.value || left.label.localeCompare(right.label); });
        var total = rows.reduce(function (sum, item) { return sum + item.value; }, 0);
        var totalLabel = document.getElementById('campaignChannelTotal');
        if (totalLabel) totalLabel.textContent = rows.length ? rows.length + ' ' + (rows.length === 1 ? 'canal' : 'canales') : 'Sin canales';
        if (!rows.length) {
            target.innerHTML = '<p class="text-muted mb-0">' + safe(empty || 'Sin datos disponibles.') + '</p>';
            return;
        }
        var cursor = 0;
        rows.forEach(function (item, index) {
            item.percentage = total ? Math.round((item.value / total) * 100) : 0;
            item.color = palette[index % palette.length];
            item.start = cursor;
            cursor += (item.value / total) * 100;
            item.end = cursor;
        });
        var gradient = rows.map(function (item) { return item.color + ' ' + item.start + '% ' + item.end + '%'; }).join(', ');
        target.innerHTML = '<div class="campaign-channel-donut-layout">' +
            '<div class="campaign-channel-donut" role="img" aria-label="Distribución de campañas por canal" style="background:conic-gradient(' + gradient + ')"><div class="campaign-channel-donut-core"><strong>' + rows.length + '</strong><span>' + (rows.length === 1 ? 'canal' : 'canales') + '</span></div></div>' +
            '<ul class="campaign-channel-legend">' + rows.map(function (item) {
                var quantity = item.value + ' ' + (item.value === 1 ? 'campaña' : 'campañas');
                return '<li><span class="campaign-channel-legend-name"><i style="background-color:' + item.color + '" aria-hidden="true"></i>' + safe(item.label) + '</span><span class="campaign-channel-legend-value"><strong>' + item.value + '</strong><small>' + item.percentage + '% · ' + quantity + '</small></span></li>';
            }).join('') + '</ul></div>';
    }

    function renderCampaignSuccessChart(targetId, campaigns) {
        var target = document.getElementById(targetId);
        var winnerLabel = document.getElementById('campaignSuccessWinner');
        var legend = document.getElementById('campaignSuccessLegend');
        if (!target) return;
        if (campaignSuccessChart) {
            try { campaignSuccessChart.destroy(); } catch (error) { /* El contenedor se vuelve a crear en cada actualización. */ }
            campaignSuccessChart = null;
        }
        if (!campaigns.length) {
            if (winnerLabel) winnerLabel.textContent = 'Sin datos';
            target.innerHTML = '<p class="text-muted mb-0 py-4">Aún no hay campañas activas o publicadas para comparar.</p>';
            if (legend) legend.innerHTML = '';
            return;
        }
        var hasResults = campaigns.some(function (campaign) { return Number(campaign.interactions || 0) > 0 || Number(campaign.prospects || 0) > 0; });
        if (!hasResults) {
            if (winnerLabel) winnerLabel.textContent = 'Sin métricas';
            target.innerHTML = '<p class="text-muted mb-0 py-4">Las campañas activas aún no tienen interacciones ni prospectos atribuidos.</p>';
            if (legend) legend.innerHTML = '';
            return;
        }
        if (typeof ApexCharts === 'undefined') {
            if (winnerLabel) winnerLabel.textContent = 'Gráfica no disponible';
            target.innerHTML = '<p class="text-muted mb-0 py-4">No se pudo cargar la gráfica comparativa.</p>';
            if (legend) legend.innerHTML = '';
            return;
        }
        var palette = ['#305b84', '#26765f', '#b7791f', '#6b5b95', '#0f766e', '#a55353'];
        var ordered = campaigns.slice().sort(function (left, right) {
            var leftScore = Number(left.prospects || 0) * 1000000 + Number(left.interviews || 0) * 1000 + Number(left.conversations || 0);
            var rightScore = Number(right.prospects || 0) * 1000000 + Number(right.interviews || 0) * 1000 + Number(right.conversations || 0);
            return rightScore - leftScore;
        });
        var winner = ordered[0];
        if (winnerLabel) winnerLabel.textContent = winner.name + ' · ' + Number(winner.prospects || 0) + ' prospectos';
        target.innerHTML = '';
        campaignSuccessChart = new ApexCharts(target, {
            chart: { type: 'scatter', height: 250, toolbar: { show: false }, zoom: { enabled: false }, animations: { speed: 380 } },
            series: campaigns.map(function (campaign, index) { return { name: campaign.name, data: [{ x: Number(campaign.interactions || 0), y: Number(campaign.prospects || 0) }], color: palette[index % palette.length] }; }),
            colors: campaigns.map(function (campaign, index) { return palette[index % palette.length]; }),
            markers: { size: 8, strokeWidth: 3, strokeColors: '#fff', hover: { size: 10 } },
            dataLabels: { enabled: false }, legend: { show: false },
            grid: { borderColor: '#e7edf3', strokeDashArray: 3, padding: { top: 8, right: 12, bottom: 0, left: 4 } },
            xaxis: { tickAmount: 4, title: { text: 'Interacciones', style: { color: '#64748b', fontSize: '11px', fontWeight: 700 } }, labels: { style: { colors: '#64748b', fontSize: '10px' } } },
            yaxis: { min: 0, forceNiceScale: true, title: { text: 'Prospectos atribuidos', style: { color: '#64748b', fontSize: '11px', fontWeight: 700 } }, labels: { style: { colors: '#64748b', fontSize: '10px' } } },
            tooltip: { shared: false, intersect: true, custom: function (context) {
                var campaign = campaigns[context.seriesIndex];
                if (!campaign) return '';
                return '<div class="campaign-success-tooltip"><strong>' + safe(campaign.name) + '</strong><span>Interacciones: <b>' + Number(campaign.interactions || 0).toLocaleString('es-MX') + '</b></span><span>Prospectos: <b>' + Number(campaign.prospects || 0).toLocaleString('es-MX') + '</b></span><span>Entrevistas: <b>' + Number(campaign.interviews || 0).toLocaleString('es-MX') + '</b></span></div>';
            } }
        });
        campaignSuccessChart.render();
        if (legend) legend.innerHTML = '<div class="campaign-success-key">' + campaigns.map(function (campaign, index) { return '<span><i style="background-color:' + palette[index % palette.length] + '" aria-hidden="true"></i>' + safe(campaign.name) + '</span>'; }).join('') + '</div>';
    }

    function setText(id, value) {
        var node = document.getElementById(id);
        if (!node) return;
        var raw = String(value == null ? '' : value);
        var match = raw.match(/^(\d+)(.*)$/);
        if (match && window.SpartaMetricCounter && typeof window.SpartaMetricCounter.animate === 'function') {
            window.requestAnimationFrame(function () {
                window.SpartaMetricCounter.animate(node, Number(match[1]), { suffix: match[2] || '', duration: 850 });
            });
            return;
        }
        node.textContent = raw;
    }

    function renderMetaRecruitmentSummary(metaAds) {
        var grouped = {};
        var latest = '';
        (metaAds || []).forEach(function (ad) {
            var campaign = String(ad.nombre_campania || '').trim();
            if (!campaign) return;
            if (!grouped[campaign]) grouped[campaign] = { name: campaign, ads: 0, vacancies: [] };
            grouped[campaign].ads += 1;
            if (ad.vacante_titulo && grouped[campaign].vacancies.indexOf(ad.vacante_titulo) === -1) grouped[campaign].vacancies.push(ad.vacante_titulo);
            if (String(ad.sincronizada_en || '') > latest) latest = String(ad.sincronizada_en || '');
        });
        var campaigns = Object.keys(grouped).map(function (key) { return grouped[key]; }).sort(function (a, b) { return a.name.localeCompare(b.name); });
        setText('metaRecruitmentCampaignCount', campaigns.length);
        setText('metaRecruitmentAdCount', (metaAds || []).length);
        setText('metaRecruitmentUpdatedAt', latest || 'Sin sincronizar');
        var target = document.getElementById('metaRecruitmentCampaignList');
        if (!target) return;
        target.innerHTML = campaigns.length
            ? '<div class="list-group list-group-flush">' + campaigns.map(function (campaign) {
                var vacancy = campaign.vacancies.length ? campaign.vacancies.join(', ') : 'Sin vacante ligada';
                return '<div class="list-group-item px-0 d-flex justify-content-between gap-3"><span><strong>' + safe(campaign.name) + '</strong><small class="d-block text-muted">' + safe(vacancy) + '</small></span><span class="text-muted text-nowrap">' + campaign.ads + ' anuncio' + (campaign.ads === 1 ? '' : 's') + '</span></div>';
            }).join('') + '</div>'
            : 'Aún no hay campañas de Reclutamiento sincronizadas.';
    }

    function refresh(state) {
        var candidates = state.candidates || [];
        var vacancies = state.vacancies || [];
        var campaigns = state.campaigns || [];
        var metaAds = state.metaAds || [];
        var analyzed = candidates.filter(function (candidate) { return Number(candidate.score) > 0; });
        var pending = candidates.filter(function (candidate) { return ['por revisar', 'asignado_lider'].includes(String(candidate.stage || '').toLowerCase()); });
        var inReview = candidates.filter(function (candidate) { return String(candidate.stage || '').toLowerCase() === 'en_revision'; });
        var interview = candidates.filter(function (candidate) { return String(candidate.stage || '').toLowerCase() === 'entrevista'; });
        var discarded = candidates.filter(function (candidate) { return String(candidate.stage || '').toLowerCase() === 'descartado'; });
        var average = analyzed.length ? Math.round(analyzed.reduce(function (sum, candidate) { return sum + Number(candidate.score || 0); }, 0) / analyzed.length) : 0;
        var activeVacancies = vacancies.filter(function (vacancy) { return !['cerrada', 'cancelada'].includes(String(vacancy.status || '').toLowerCase()); });
        var scheduled = campaigns.filter(function (campaign) { return ['programada', 'lista para publicar'].includes(String(campaign.status || '').toLowerCase()); });
        var totalReach = campaigns.reduce(function (sum, campaign) { return sum + Number(campaign.reach || 0); }, 0);
        var totalImpressions = campaigns.reduce(function (sum, campaign) { return sum + Number(campaign.impressions || 0); }, 0);
        var totalInteractions = campaigns.reduce(function (sum, campaign) { return sum + Number(campaign.interactions || 0); }, 0);
        var totalConversations = campaigns.reduce(function (sum, campaign) { return sum + Number(campaign.conversations || 0); }, 0);

        setText('recruitmentAnalyzedCount', analyzed.length);
        setText('recruitmentAverageScore', analyzed.length ? average + '%' : '—');
        setText('recruitmentInterviewCount', interview.length);
        setText('recruitmentUrgentVacancies', activeVacancies.filter(function (vacancy) { return String(vacancy.priority || '').toLowerCase() === 'urgente'; }).length);
        setText('campaignTotalCount', campaigns.length);
        setText('campaignScheduledCount', scheduled.length);
        setText('campaignDraftCount', campaigns.filter(function (campaign) { return String(campaign.status || '').toLowerCase() === 'borrador'; }).length);
        setText('campaignChannelCount', Object.keys(countCampaignChannels(campaigns)).length);

        var campaignCards = document.querySelectorAll('[data-recruitment-section="campaigns"] .recruitment-metric-card');
        if (campaignCards.length < 4) {
            var legacyCards = document.querySelectorAll('[data-recruitment-section="campaigns"] > .row:nth-child(2) .card');
            if (legacyCards[2]) {
                legacyCards[2].classList.add('recruitment-metric-card');
                var etiquetaInteracciones = legacyCards[2].querySelector('small');
                var valorInteracciones = legacyCards[2].querySelector('h4');
                var detalleInteracciones = legacyCards[2].querySelector('small:last-child');
                if (etiquetaInteracciones) etiquetaInteracciones.textContent = 'Interacciones';
                if (valorInteracciones) valorInteracciones.textContent = totalInteractions.toLocaleString('es-MX');
                if (detalleInteracciones) detalleInteracciones.textContent = totalInteractions ? 'Datos registrados en publicaciones' : 'Sin datos sincronizados';
            }
            if (legacyCards[3]) {
                legacyCards[3].classList.add('recruitment-metric-card');
                var etiquetaConversaciones = legacyCards[3].querySelector('small');
                var valorConversaciones = legacyCards[3].querySelector('h4');
                var detalleConversaciones = legacyCards[3].querySelector('small:last-child');
                if (etiquetaConversaciones) etiquetaConversaciones.textContent = 'Conversaciones';
                if (valorConversaciones) valorConversaciones.textContent = totalConversations.toLocaleString('es-MX');
                if (detalleConversaciones) detalleConversaciones.textContent = totalConversations ? 'Originadas por publicaciones' : 'Sin datos sincronizados';
            }
        }
        var campaignLegacyCards = document.querySelectorAll('[data-recruitment-section="campaigns"] > .row:nth-child(2) .card');
        if (campaignLegacyCards[0]) {
            var etiquetaAlcance = campaignLegacyCards[0].querySelector('small');
            var valorAlcance = campaignLegacyCards[0].querySelector('h4');
            var detalleAlcance = campaignLegacyCards[0].querySelector('small:last-child');
            if (etiquetaAlcance) etiquetaAlcance.textContent = 'Alcance';
            if (valorAlcance) valorAlcance.textContent = totalReach.toLocaleString('es-MX');
            if (detalleAlcance) detalleAlcance.textContent = totalReach ? 'Datos registrados en publicaciones' : 'Sin datos sincronizados';
        }
        if (campaignLegacyCards[1]) {
            var etiquetaImpresiones = campaignLegacyCards[1].querySelector('small');
            var valorImpresiones = campaignLegacyCards[1].querySelector('h4');
            var detalleImpresiones = campaignLegacyCards[1].querySelector('small:last-child');
            if (etiquetaImpresiones) etiquetaImpresiones.textContent = 'Impresiones';
            if (valorImpresiones) valorImpresiones.textContent = totalImpressions.toLocaleString('es-MX');
            if (detalleImpresiones) detalleImpresiones.textContent = totalImpressions ? 'Datos registrados en publicaciones' : 'Sin datos sincronizados';
        }

        var visualDetails = document.getElementById('campaignVisualDetails');
        if (visualDetails) {
            visualDetails.innerHTML = '<div class="col-lg-6"><div class="card h-100 campaign-insight-card"><div class="card-header d-flex align-items-center justify-content-between gap-3"><div><span class="campaign-insight-overline">Resumen de publicación</span><h5 class="mb-0"><i class="fa-solid fa-bullhorn me-2" aria-hidden="true"></i>Campañas por canal</h5></div><span id="campaignChannelTotal" class="campaign-insight-total">Sin campañas</span></div><div id="campaignChannelPerformance" class="card-body"></div></div></div>' +
                '<div class="col-lg-6"><div class="card h-100 campaign-insight-card campaign-success-card"><div class="card-header d-flex align-items-center justify-content-between gap-3"><div><span class="campaign-insight-overline">Desempeño comparativo</span><h5 class="mb-0"><i class="fa-solid fa-arrow-trend-up me-2" aria-hidden="true"></i>Éxito de campañas activas</h5></div><span id="campaignSuccessWinner" class="campaign-insight-total">Sin datos</span></div><div class="card-body"><p class="campaign-success-description">Más arriba y a la derecha significa mayor resultado.</p><div id="campaignSuccessScatter" class="campaign-success-scatter"></div><div id="campaignSuccessLegend"></div></div></div></div>';
        }

        renderBars('recruitmentFunnel', {
            'Prospectos recibidos': candidates.length,
            'CV analizados': analyzed.length,
            'En revisión': inReview.length + pending.length,
            'Entrevista': interview.length,
            'Descartados': discarded.length
        }, 'Aún no hay prospectos para calcular el embudo.');
        renderBars('recruitmentChannels', countBy(candidates, 'source'), 'Aún no hay origen de prospectos registrado.');
        renderCampaignChannels('campaignChannelPerformance', countCampaignChannels(campaigns), 'Aún no hay campañas registradas.');
        renderCampaignSuccessChart('campaignSuccessScatter', campaigns.filter(function (campaign) {
            return ['activa', 'publicada'].includes(String(campaign.status || '').toLowerCase());
        }));
        renderMetaRecruitmentSummary(metaAds);
    }

    window.ReclutamientoInsights = { refresh: refresh };
}(window, document));
