<?php
// public/index.php
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/functions.php';
?>

<style>
    /* --------- Donut / Console Styling ---------- */
    #statusPanel .card-header {
        background: linear-gradient(90deg, #0d1117, #1f1f1f);
        border-bottom: 1px solid #222;
    }

    .donut-row {
        display: flex;
        flex-wrap: wrap;
        gap: 1.5rem;
        justify-content: center;
    }

    .donut-card {
        position: relative;
        width: 140px;
        height: 140px;
    }

    .donut-chart {
        width: 100%;
        height: 100%;
        transform: rotate(-90deg);
    }

    .donut-ring {
        fill: transparent;
        stroke: #e5e7eb; /* light gray */
        stroke-width: 3.5;
    }

    .donut-segment {
        fill: transparent;
        stroke-width: 3.5;
        stroke-linecap: round;
        stroke-dasharray: 0 100;
        transition: stroke-dasharray 0.4s ease;
    }

    .donut-blue   { stroke: #0d6efd; }
    .donut-orange { stroke: #fd7e14; }
    .donut-green  { stroke: #20c997; }

    .donut-center {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        pointer-events: none;
        text-align: center;
    }

    .donut-value {
        font-size: 1.2rem;
        font-weight: 700;
        color: #111827;
        line-height: 1.2;
    }

    .donut-label {
        font-size: 0.75rem;
        color: #6b7280;
    }

    #xmlPreview {
        font-family: "JetBrains Mono", "Fira Code", monospace;
        font-size: 12px;
    }
</style>

<div class="bg-white border-bottom py-5 mb-4">
    <div class="container text-center">
        <div class="d-inline-flex align-items-center justify-content-center bg-light rounded-circle mb-3"
             style="width: 64px; height: 64px;">
            <i class="fa-solid fa-sitemap text-primary fa-2x"></i>
        </div>
        <h1 class="fw-bold text-dark display-6 mb-1">XML Sitemap Generator</h1>
        <p class="lead text-secondary mb-0 fs-6">
            Crawl your website and generate an XML sitemap using a dedicated crawler.
        </p>
    </div>
</div>

<main class="container pb-5">
    <div class="row g-4">

        <!-- CONFIGURATION --------------------------------------------------->
        <div class="col-lg-12">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="fw-bold m-0 text-dark">
                        <i class="fa-solid fa-sliders me-2 text-primary"></i>Configuration
                    </h5>
                </div>
                <div class="card-body p-4">
                    <form id="genForm" autocomplete="off">
                        <!-- Domain -->
                        <div class="mb-4">
                            <label class="form-label fw-bold small text-uppercase text-secondary">
                                Target Website URL
                            </label>
                            <div class="input-group input-group-lg">
                                <span class="input-group-text bg-light border-end-0">
                                    <i class="fa-solid fa-globe text-muted"></i>
                                </span>
                                <input id="domain" name="domain"
                                       class="form-control border-start-0 ps-0"
                                       placeholder="https://example.com" type="url" required>
                            </div>
                        </div>

                        <h6 class="fw-bold small text-muted border-bottom pb-2 mb-2">
                            Crawl Limits
                        </h6>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Max pages</label>
                                <select id="max_pages" name="max_pages" class="form-select">
                                    <option value="50">50 pages</option>
                                    <option value="100" selected>100 pages</option>
                                    <option value="200">200 pages</option>
                                    <option value="500">500 pages</option>
                                    <option value="1000">1000 pages</option>
                                    <option value="2000">2000 pages</option>
                                    <option value="2000">4000 pages</option>
                                    <option value="2000">5000 pages</option>
                                    <option value="2000">8000 pages</option>
                                    <option value="2000">10000 pages</option>
                                    <option value="2000">12000 pages</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Crawl depth</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light">
                                        <i class="fa-solid fa-layer-group"></i>
                                    </span>
                                    <input id="depth" name="depth" class="form-control"
                                           type="number" value="3" min="0" max="10">
                                </div>
                            </div>
                        </div>

                        <h6 class="fw-bold small text-muted border-bottom pb-2 mb-2">
                            XML Attributes
                        </h6>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Change frequency</label>
                                <select id="changefreq" name="changefreq" class="form-select">
                                    <option value="none" selected>None</option>
                                    <option value="always">Always</option>
                                    <option value="hourly">Hourly</option>
                                    <option value="daily">Daily</option>
                                    <option value="weekly">Weekly</option>
                                    <option value="monthly">Monthly</option>
                                    <option value="yearly">Yearly</option>
                                    <option value="never">Never</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Default priority</label>
                                <select id="default_priority" name="default_priority" class="form-select">
                                    <option value="">None</option>
                                    <option value="1.0">1.0 (Highest)</option>
                                    <option value="0.8">0.8</option>
                                    <option value="0.5" selected>0.5 (Normal)</option>
                                    <option value="0.3">0.3 (Low)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Last modified date</label>
                                <select id="modified_option" name="modified_option" class="form-select">
                                    <option value="none" selected>Do not include</option>
                                    <option value="today">Use today</option>
                                    <option value="custom">Custom date</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Custom date</label>
                                <input id="modified_date" name="modified_date"
                                       class="form-control" type="date" disabled>
                            </div>
                        </div>

                        <div class="bg-light rounded p-3 mb-4 border">
                            <label class="fw-bold small text-muted mb-2 d-block">Include tags:</label>
                            <div class="d-flex flex-wrap gap-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox"
                                           id="include_lastmod" name="include_lastmod">
                                    <label class="form-check-label small" for="include_lastmod">lastmod</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox"
                                           id="include_changefreq" name="include_changefreq">
                                    <label class="form-check-label small" for="include_changefreq">changefreq</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox"
                                           id="include_priority" name="include_priority">
                                    <label class="form-check-label small" for="include_priority">priority</label>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between">
                          
                            <button id="generateBtn" class="btn btn-info fw-bold px-4" type="submit">
                                <i class="fa-solid fa-play me-2"></i>Queue sitemap job
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- JOB CONSOLE ----------------------------------------------------->
        <div class="col-lg-10">

            <div id="statusPanel" class="card shadow-sm border-0 d-none">

                <!-- Header with timer -->
                <div class="card-header text-white py-3 d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-terminal fa-lg text-info"></i>
                        <span class="fw-bold fs-5">Sitemap Job Console</span>

                        <!-- timer -->
                        <span id="elapsedTime" class="badge bg-secondary ms-3 px-3 py-2 fs-6">
                            Time: 00:00
                        </span>

                        <!-- status badge -->
                        <span id="headerStatusBadge" class="badge bg-secondary px-3 py-2 fs-6">
                            Pending
                        </span>
                    </div>

                    <span id="jobId" class="badge bg-secondary font-monospace fs-6"></span>
                </div>

                <div class="card-body p-4">

                    <!-- Donut row (4 round cards like screenshot) -->
                    <div class="donut-row mb-4">

                        <!-- URLs found -->
                        <div class="donut-card">
                            <svg viewBox="0 0 36 36" class="donut-chart">
                                <circle class="donut-ring" cx="18" cy="18" r="15.915"></circle>
                                <circle id="donutFoundCircle"
                                        class="donut-segment donut-blue"
                                        cx="18" cy="18" r="15.915"></circle>
                            </svg>
                            <div class="donut-center">
                                <div id="donutFoundValue" class="donut-value">0</div>
                                <div class="donut-label">URLs found</div>
                            </div>
                        </div>

                        <!-- Processed (crawled) -->
                        <div class="donut-card">
                            <svg viewBox="0 0 36 36" class="donut-chart">
                                <circle class="donut-ring" cx="18" cy="18" r="15.915"></circle>
                                <circle id="donutProcessedCircle"
                                        class="donut-segment donut-orange"
                                        cx="18" cy="18" r="15.915"></circle>
                            </svg>
                            <div class="donut-center">
                                <div id="donutProcessedValue" class="donut-value">0</div>
                                <div class="donut-label">Processed</div>
                            </div>
                        </div>

                        <!-- Queue (found - crawled) -->
                        <div class="donut-card">
                            <svg viewBox="0 0 36 36" class="donut-chart">
                                <circle class="donut-ring" cx="18" cy="18" r="15.915"></circle>
                                <circle id="donutQueueCircle"
                                        class="donut-segment donut-orange"
                                        cx="18" cy="18" r="15.915"></circle>
                            </svg>
                            <div class="donut-center">
                                <div id="donutQueueValue" class="donut-value">0</div>
                                <div class="donut-label">Queue</div>
                            </div>
                        </div>

                        <!-- URLs added (same as crawled) -->
                        <div class="donut-card">
                            <svg viewBox="0 0 36 36" class="donut-chart">
                                <circle class="donut-ring" cx="18" cy="18" r="15.915"></circle>
                                <circle id="donutAddedCircle"
                                        class="donut-segment donut-green"
                                        cx="18" cy="18" r="15.915"></circle>
                            </svg>
                            <div class="donut-center">
                                <div id="donutAddedValue" class="donut-value">0</div>
                                <div class="donut-label">URLs added</div>
                            </div>
                        </div>

                    </div>

                    <!-- Text status -->
                    <div class="mb-3">
                        <span class="fw-bold text-secondary">Job Status:</span>
                        <span id="jobStatus" class="fw-bold text-dark">Queued</span>
                        <span class="text-muted small ms-2">
                            (<span id="foundCount">0</span> discovered,
                             <span id="crawledCount">0</span> crawled)
                        </span>
                    </div>

                    <!-- Buttons -->
                    <div class="d-flex gap-3 mt-3">
                        <button id="copyXmlBtn" class="btn btn-outline-primary btn-sm d-none">
                            <i class="fa-solid fa-copy me-1"></i>Copy XML
                        </button>
                        <a id="saveXmlBtn" class="btn btn-success btn-sm d-none" href="#">
                            <i class="fa-solid fa-download me-1"></i>Download XML
                        </a>
                    </div>

                    <!-- XML Preview -->
                    <pre id="xmlPreview"
                         class="mt-4 small bg-dark text-light rounded p-3 d-none"
                         style="max-height: 250px; overflow:auto; border-left: 4px solid #0dcaf0;"></pre>
                </div>
            </div>

            <!-- Info card -->
            <div class="card bg-light border-0 mt-3">
                <div class="card-body">
                    <h6 class="fw-bold">
                        <i class="fa-solid fa-circle-info text-info me-2"></i>How it works
                    </h6>
                    <p class="small text-secondary mb-0">
                        Your job is queued in the database. A separate worker script crawls the site and
                        generates the XML file. When done, you can preview or download the sitemap here.
                    </p>
                </div>
            </div>

        </div>

    </div>
</main>

<script>
$(function () {
    var jobId = null;
    var pollTimer = null;
    var elapsedTimer = null;
    var elapsedSeconds = 0;

    function formatTime(sec) {
        var h = Math.floor(sec / 3600);
        var m = Math.floor((sec % 3600) / 60);
        var s = sec % 60;
        if (h > 0) {
            return 'Time: ' +
                String(h).padStart(2, '0') + ':' +
                String(m).padStart(2, '0') + ':' +
                String(s).padStart(2, '0');
        }
        return 'Time: ' +
            String(m).padStart(2, '0') + ':' +
            String(s).padStart(2, '0');
    }

    function startElapsed() {
        if (elapsedTimer) clearInterval(elapsedTimer);
        elapsedSeconds = 0;
        $('#elapsedTime').text('Time: 00:00');
        elapsedTimer = setInterval(function () {
            elapsedSeconds++;
            $('#elapsedTime').text(formatTime(elapsedSeconds));
        }, 1000);
    }

    function stopElapsed() {
        if (elapsedTimer) {
            clearInterval(elapsedTimer);
            elapsedTimer = null;
        }
    }

    function updateDonut(circleId, valueId, pct, value) {
        var circle = document.getElementById(circleId);
        var valEl = document.getElementById(valueId);

        if (pct < 0) pct = 0;
        if (pct > 100) pct = 100;

        if (circle) {
            circle.style.strokeDasharray = pct + ' ' + (100 - pct);
        }
        if (valEl) {
            valEl.textContent = value;
        }
    }

    function resetConsole() {
        $('#statusPanel').addClass('d-none');
        $('#jobId').text('');
        $('#jobStatus').text('Queued');
        $('#foundCount').text('0');
        $('#crawledCount').text('0');

        // reset donuts
        updateDonut('donutFoundCircle',     'donutFoundValue',     0, 0);
        updateDonut('donutProcessedCircle', 'donutProcessedValue', 0, 0);
        updateDonut('donutQueueCircle',     'donutQueueValue',     0, 0);
        updateDonut('donutAddedCircle',     'donutAddedValue',     0, 0);

        $('#headerStatusBadge')
            .removeClass()
            .addClass('badge bg-secondary px-3 py-2 fs-6')
            .text('Pending');

        $('#copyXmlBtn, #saveXmlBtn').addClass('d-none');
        $('#xmlPreview').addClass('d-none').text('');

        $('#elapsedTime').text('Time: 00:00');
        stopElapsed();

        if (pollTimer) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
    }

    resetConsole();

    // Enable/disable custom date
    $('#modified_option').on('change', function () {
        if ($(this).val() === 'custom') {
            $('#modified_date').prop('disabled', false);
        } else {
            $('#modified_date').prop('disabled', true).val('');
        }
    });

    $('#genForm').on('submit', function (e) {
        e.preventDefault();
        resetConsole();

        var domain = $('#domain').val().trim();
        if (!domain || (!domain.startsWith('http://') && !domain.startsWith('https://'))) {
            alert('Please enter a full URL with http:// or https://');
            return;
        }

        var payload = {
            domain: domain,
            max_pages: $('#max_pages').val(),
            depth: $('#depth').val(),
            changefreq: $('#changefreq').val(),
            default_priority: $('#default_priority').val(),
            modified_option: $('#modified_option').val(),
            modified_date: $('#modified_date').val(),
            include_lastmod: $('#include_lastmod').is(':checked') ? 1 : 0,
            include_changefreq: $('#include_changefreq').is(':checked') ? 1 : 0,
            include_priority: $('#include_priority').is(':checked') ? 1 : 0
        };

        $('#generateBtn').prop('disabled', true).text('Queuing...');
        $.post('submit_job.php', payload, function (res) {
            $('#generateBtn').prop('disabled', false).text('Queue sitemap job');

            if (!res || !res.success) {
                alert('Error: ' + (res && res.error ? res.error : 'Server error'));
                return;
            }

            jobId = res.job_id;
            $('#jobId').text(jobId);
            $('#statusPanel').removeClass('d-none');
            $('#jobStatus').text('QUEUED');

            $('#headerStatusBadge')
                .removeClass()
                .addClass('badge bg-warning text-dark px-3 py-2 fs-6')
                .text('Running');

            startElapsed();
            pollNow();
            pollTimer = setInterval(pollNow, 2000);

        }, 'json').fail(function () {
            $('#generateBtn').prop('disabled', false).text('Queue sitemap job');
            alert('Submit failed (network/server error)');
        });
    });

    function pollNow() {
        if (!jobId) return;

        $.getJSON('job_status.php', {id: jobId}, function (data) {
            if (!data || !data.success) return;

            var discovered = data.discovered || 0;
            var crawled = data.crawled || 0;
            var status = data.status || '';
            var maxp = data.max_pages || 0;

            var queue = discovered - crawled;
            if (queue < 0) queue = 0;

            $('#foundCount').text(discovered);
            $('#crawledCount').text(crawled);
            $('#jobStatus').text(status.toUpperCase());

            // percentages
            var pFound = 0, pProcessed = 0, pQueue = 0, pAdded = 0;
            if (maxp > 0) {
                pFound     = Math.round((discovered / maxp) * 100);
                pProcessed = Math.round((crawled     / maxp) * 100);
                pQueue     = Math.round((queue       / maxp) * 100);
                pAdded     = pProcessed;
            }

            updateDonut('donutFoundCircle',     'donutFoundValue',     pFound,     discovered);
            updateDonut('donutProcessedCircle', 'donutProcessedValue', pProcessed, crawled);
            updateDonut('donutQueueCircle',     'donutQueueValue',     pQueue,     queue);
            updateDonut('donutAddedCircle',     'donutAddedValue',     pAdded,     crawled);

            // status badge color
            if (status === 'running') {
                $('#headerStatusBadge')
                    .removeClass()
                    .addClass('badge bg-warning text-dark px-3 py-2 fs-6')
                    .text('Running');
            } else if (status === 'done') {
                $('#headerStatusBadge')
                    .removeClass()
                    .addClass('badge bg-success px-3 py-2 fs-6')
                    .text('Completed');
            } else if (status === 'failed') {
                $('#headerStatusBadge')
                    .removeClass()
                    .addClass('badge bg-danger px-3 py-2 fs-6')
                    .text('Failed');
            } else {
                $('#headerStatusBadge')
                    .removeClass()
                    .addClass('badge bg-secondary px-3 py-2 fs-6')
                    .text('Pending');
            }

            if (status === 'done') {
                clearInterval(pollTimer);
                pollTimer = null;
                stopElapsed();

                if (data.result_file) {
                    $('#saveXmlBtn')
                        .removeClass('d-none')
                        .attr('href', 'download.php?file=' + encodeURIComponent(data.result_file));
                }

                $('#copyXmlBtn').removeClass('d-none');

                // fetch xml preview
                $.getJSON('job_status.php', {id: jobId, fetch_xml: 1}, function (d2) {
                    if (d2 && d2.xml) {
                        $('#xmlPreview').removeClass('d-none').text(d2.xml);
                    }
                });

            } else if (status === 'failed') {
                clearInterval(pollTimer);
                pollTimer = null;
                stopElapsed();
                alert('Job failed: ' + (data.error || 'unknown error'));
            }
        });
    }

    // copy from preview
    $('#copyXmlBtn').on('click', function () {
        var xml = $('#xmlPreview').text();
        if (!xml) {
            alert('Nothing to copy.');
            return;
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(xml).then(function () {
                alert('XML copied to clipboard.');
            }, function () {
                alert('Copy failed.');
            });
        } else {
            var ta = $('<textarea>').val(xml).appendTo('body').select();
            document.execCommand('copy');
            ta.remove();
            alert('XML copied to clipboard.');
        }
    });

});
</script>

<?php
require __DIR__ . '/includes/footer.php';
?>
