<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/110/three.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/dxf-parser"></script>
<script>
    window.SampleRequestCadDetail = (function () {
        var detailsUrlBase = @json(url('admin/sample-requests/cad-details'));
        var requestToken = 0;

        function escapeHtml(str) {
            return String(str == null ? '' : str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function hide($panel) {
            $panel.hide().empty();
        }

        function renderDxf(viewerEl, dxfFileUrl) {
            if (!viewerEl || !dxfFileUrl || typeof THREE === 'undefined' || !window.DxfParser) {
                return;
            }

            fetch(dxfFileUrl)
                .then(function (response) { return response.text(); })
                .then(function (dxfData) {
                    var parser = new window.DxfParser();
                    var dxfParsed = parser.parseSync(dxfData);
                    if (!dxfParsed || !dxfParsed.entities) {
                        return;
                    }

                    var scene = new THREE.Scene();
                    var camera = new THREE.OrthographicCamera(-100, 100, 100, -100, 1, 1000);
                    camera.position.set(0, 0, 200);
                    camera.lookAt(0, 0, 0);

                    var renderer = new THREE.WebGLRenderer({ alpha: true });
                    renderer.setClearColor(0xffffff, 1);
                    viewerEl.innerHTML = '';
                    viewerEl.appendChild(renderer.domElement);

                    var minX = Infinity, maxX = -Infinity, minY = Infinity, maxY = -Infinity;
                    var scaleFactor = 0.5;

                    dxfParsed.entities.forEach(function (entity) {
                        if (entity.type !== 'LINE' || !entity.vertices || entity.vertices.length < 2) {
                            return;
                        }

                        var color = 0x333333;
                        if (entity.color) {
                            if (entity.color === 16776960) {
                                color = new THREE.Color(9268488);
                            } else if (entity.color === 65280) {
                                color = new THREE.Color(4447616);
                            } else if (entity.color === 16711680) {
                                color = new THREE.Color(16750135);
                            } else {
                                color = new THREE.Color(entity.color);
                            }
                        }

                        entity.vertices.forEach(function (vertex) {
                            minX = Math.min(minX, vertex.x);
                            maxX = Math.max(maxX, vertex.x);
                            minY = Math.min(minY, vertex.y);
                            maxY = Math.max(maxY, vertex.y);
                        });

                        var scaledVertices = entity.vertices.map(function (vertex) {
                            return { x: vertex.x * scaleFactor, y: vertex.y * scaleFactor };
                        });

                        var geometry = new THREE.BufferGeometry();
                        var lineVertices = new Float32Array([
                            scaledVertices[0].x, scaledVertices[0].y, 0,
                            scaledVertices[1].x, scaledVertices[1].y, 0
                        ]);
                        geometry.setAttribute('position', new THREE.BufferAttribute(lineVertices, 3));

                        var material = new THREE.LineBasicMaterial({
                            color: color,
                            linewidth: 2,
                            opacity: 1
                        });
                        scene.add(new THREE.Line(geometry, material));
                    });

                    if (!isFinite(minX) || !isFinite(maxX) || !isFinite(minY) || !isFinite(maxY)) {
                        return;
                    }

                    var padding = 10;
                    camera.left = (minX - padding) * scaleFactor;
                    camera.right = (maxX + padding) * scaleFactor;
                    camera.top = (maxY + padding) * scaleFactor;
                    camera.bottom = (minY - padding) * scaleFactor;
                    camera.updateProjectionMatrix();
                    camera.position.set(0, 0, Math.max(maxX - minX, maxY - minY) * 1.5 * scaleFactor);
                    camera.lookAt(0, 0, 0);

                    var width = Math.max(120, (maxX - minX + 2 * padding) * scaleFactor);
                    var height = Math.max(120, (maxY - minY + 2 * padding) * scaleFactor);
                    var maxBox = 320;
                    if (width > maxBox || height > maxBox) {
                        var ratio = Math.min(maxBox / width, maxBox / height);
                        width *= ratio;
                        height *= ratio;
                    }
                    renderer.setSize(width, height);
                    renderer.render(scene, camera);
                })
                .catch(function (error) {
                    console.error('Error loading DXF:', error);
                    viewerEl.innerHTML = '<div class="sr-cad-dxf-error">Unable to render DXF</div>';
                });
        }

        function renderCard(data) {
            var metaBits = [];
            if (data.cad_no) metaBits.push('<span class="sr-cad-chip">CAD# ' + escapeHtml(data.cad_no) + '</span>');
            if (data.name) metaBits.push('<span class="sr-cad-chip muted">' + escapeHtml(data.name) + '</span>');
            if (data.size) metaBits.push('<span class="sr-cad-chip muted">' + escapeHtml(data.size) + '</span>');
            if (data.product_name) metaBits.push('<span class="sr-cad-chip muted">' + escapeHtml(data.product_name) + '</span>');

            var categoryHtml = '';
            if (data.category && data.category.name) {
                var color = data.category.color || '#1d4ed8';
                categoryHtml = '<div class="sr-cad-category">' +
                    (data.category.image
                        ? '<div class="sr-cad-category-img"><img src="' + escapeHtml(data.category.image) + '" alt="' + escapeHtml(data.category.name) + '"></div>'
                        : '<div class="sr-cad-category-img placeholder"><i class="voyager-photos"></i></div>') +
                    '<div class="sr-cad-category-info">' +
                    '<div class="sr-cad-section-title" style="margin-bottom:4px;">Category</div>' +
                    '<div class="sr-cad-category-name" style="color:' + escapeHtml(color) + ';">' + escapeHtml(data.category.name) + '</div>' +
                    (data.product_name ? '<div class="sr-cad-category-sub">' + escapeHtml(data.product_name) + '</div>' : '') +
                    '</div></div>';
            } else {
                categoryHtml = '<div class="sr-cad-category empty">' +
                    '<div class="sr-cad-section-title">Category</div>' +
                    '<p class="sr-cad-empty">No category linked to this CAD.</p></div>';
            }

            var jobsHtml = '';
            if (data.jobs && data.jobs.length) {
                jobsHtml = '<div class="sr-cad-jobs">' +
                    '<div class="sr-cad-section-title">Used in Queries <span>' + data.jobs.length + '</span></div>' +
                    '<div class="sr-cad-job-list">' +
                    data.jobs.map(function (job) {
                        return '<div class="sr-cad-job-item">' +
                            '<i class="voyager-bag"></i>' +
                            '<div>' +
                            '<div class="sr-cad-job-name">' + escapeHtml(job.job_name) + '</div>' +
                            (job.query_id ? '<div class="sr-cad-job-meta">Query #' + escapeHtml(job.query_id) +
                                (job.order_no ? ' · Order #' + escapeHtml(job.order_no) : '') + '</div>' : '') +
                            '</div></div>';
                    }).join('') +
                    '</div></div>';
            } else {
                jobsHtml = '<div class="sr-cad-jobs empty"><div class="sr-cad-section-title">Used in Queries</div>' +
                    '<p class="sr-cad-empty">This CAD is not linked to any query details yet.</p></div>';
            }

            var dxfHtml = '';
            if (data.dxf_files && data.dxf_files.length) {
                dxfHtml = '<div class="sr-cad-dxf-wrap">' +
                    '<div class="sr-cad-section-title">DXF Preview</div>' +
                    '<div class="sr-cad-dxf-grid">' +
                    data.dxf_files.map(function (file) {
                        return '<div class="sr-cad-dxf-card parent" data-dxf-index="' + file.index + '">' +
                            '<div class="sr-cad-dxf-head">' +
                            '<strong>DXF File ' + file.index + '</strong>' +
                            '<a href="' + escapeHtml(file.download_url) + '" class="sr-btn sr-btn-info" style="padding:4px 8px;font-size:11px;">' +
                            '<i class="voyager-download"></i> Download</a>' +
                            '</div>' +
                            '<div class="sr-cad-dxf-viewer" id="sr_dxf_viewer_' + file.index + '"></div>' +
                            '</div>';
                    }).join('') +
                    '</div></div>';
            } else {
                dxfHtml = '<div class="sr-cad-dxf-wrap empty"><div class="sr-cad-section-title">DXF Preview</div>' +
                    '<p class="sr-cad-empty">No DXF file available for this CAD.</p></div>';
            }

            return '<div class="sr-cad-detail-card">' +
                '<div class="sr-cad-detail-head">' +
                '<div><h4>CAD Details</h4><p>Preview and usage for the selected CAD</p></div>' +
                '<div class="sr-cad-chips">' + metaBits.join('') + '</div>' +
                '</div>' +
                '<div class="sr-cad-detail-body">' + categoryHtml + jobsHtml + dxfHtml + '</div>' +
                '</div>';
        }

        function load(cadId, $panel) {
            requestToken += 1;
            var token = requestToken;

            if (!cadId) {
                hide($panel);
                return;
            }

            $panel.show().html(
                '<div class="sr-cad-detail-card loading">' +
                '<div class="sr-cad-detail-head"><h4>CAD Details</h4><p>Loading CAD preview...</p></div>' +
                '</div>'
            );

            $.ajax({
                url: detailsUrlBase + '/' + cadId,
                method: 'GET',
                success: function (res) {
                    if (token !== requestToken) return;
                    if (!res.status || !res.data) {
                        $panel.html('<div class="sr-cad-detail-card"><p class="sr-cad-empty">Unable to load CAD details.</p></div>');
                        return;
                    }
                    $panel.html(renderCard(res.data));
                    (res.data.dxf_files || []).forEach(function (file) {
                        renderDxf(document.getElementById('sr_dxf_viewer_' + file.index), file.url);
                    });
                },
                error: function () {
                    if (token !== requestToken) return;
                    $panel.html('<div class="sr-cad-detail-card"><p class="sr-cad-empty">Failed to load CAD details.</p></div>');
                }
            });
        }

        return { load: load, hide: hide };
    })();
</script>
