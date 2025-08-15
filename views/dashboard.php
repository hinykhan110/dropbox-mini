<?php
/** @var array $logged */
/** @var string $urlUsersList */
/** @var string $urlBasePost */
/** @var string $urlDbxList */
?>
<!doctype html>
<html>

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Dashboard | Dropbox Mini</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" />
    <style>
    body {
        background: #f5f7fb
    }

    .navbar-brand {
        font-weight: 700
    }

    .card {
        border-radius: 12px
    }

    .table th,
    .table td {
        vertical-align: middle
    }

    .thumb-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
        gap: 14px
    }

    .thumb {
        background: #fff;
        border: 1px solid #e7e7e7;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(0, 0, 0, .04)
    }

    .thumb .thumb-preview {
        width: 100%;
        aspect-ratio: 1/1;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f7f8fb;
        overflow: hidden
    }

    .thumb .thumb-preview img {
        max-width: 100%;
        max-height: 100%;
        display: block
    }

    .thumb .thumb-body {
        padding: 8px 10px
    }

    .thumb .name {
        font-size: .85rem;
        margin: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis
    }

    .thumb .meta {
        font-size: .75rem;
        color: #6b7280
    }

    .thumb .folder-icon {
        font-size: 54px;
        opacity: .6
    }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">Dropbox Mini</a>
            <div class="d-flex">
                <span class="navbar-text me-3"><?= htmlspecialchars($logged['name']) ?></span>
                <a class="btn btn-outline-light btn-sm"
                    href="<?= htmlspecialchars(base_url(['action'=>'logout'])) ?>">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container my-4">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">Your Dropbox</h5>
                            <div>
                                <?php if(empty($logged['dropbox_access_token'])): ?>
                                <a class="btn btn-primary btn-sm"
                                    href="<?= htmlspecialchars(base_url(['action'=>'oauth_connect'])) ?>">Connect
                                    Dropbox</a>
                                <?php else: ?>
                                <button id="btnDisconnect" class="btn btn-outline-danger btn-sm">Disconnect</button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <hr />

                        <?php if(!empty($logged['dropbox_access_token'])): ?>
                        <div class="mb-3">
                            <form id="uploadForm" enctype="multipart/form-data">
                                <input type="hidden" name="action" value="dbx_upload" />
                                <div class="input-group">
                                    <input class="form-control" type="file" name="file" required />
                                    <input class="form-control" type="text" name="path"
                                        placeholder="/filename.ext (optional)" />
                                    <button class="btn btn-success">Upload</button>
                                </div>
                                <div class="form-text">If "path" is empty, file will upload to root with original
                                    filename.</div>
                            </form>
                        </div>
                        <div class="mb-3">
                            <form id="createFolderForm">
                                <input type="hidden" name="action" value="dbx_create_folder" />
                                <div class="input-group">
                                    <input class="form-control" type="text" name="folder" placeholder="/New Folder"
                                        required />
                                    <button class="btn btn-secondary">Create Folder</button>
                                </div>
                            </form>
                            <div class="thumb-toolbar d-flex justify-content-between align-items-center mb-2">
                                <div class="small text-muted">Double-click folder to open (coming soon)</div>
                                <div class="small"><span id="gridCount">0</span> items</div>
                            </div>
                            <div id="dbxGrid" class="thumb-grid"></div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm table-striped align-middle">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Type</th>
                                        <th>Path</th>
                                    </tr>
                                </thead>
                                <tbody id="dbxListBody"></tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-info mb-0">Connect your Dropbox to list files and upload.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title">Users</h5>
                        <form id="userForm" class="mb-3">
                            <input type="hidden" name="action" value="user_save" />
                            <input type="hidden" name="id" />
                            <div class="mb-2"><input class="form-control" name="name" placeholder="Name" required />
                            </div>
                            <div class="mb-2"><input class="form-control" name="email" type="email" placeholder="Email"
                                    required /></div>
                            <div class="mb-2"><input class="form-control" name="password" type="password"
                                    placeholder="Password (leave blank to keep)" /></div>
                            <div class="d-grid gap-2">
                                <button class="btn btn-primary" id="btnSaveUser">Save</button>
                                <button class="btn btn-secondary" id="btnReset" type="button">Reset</button>
                            </div>
                        </form>
                        <div class="table-responsive" style="max-height:360px;overflow:auto;">
                            <table class="table table-sm table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>DBX</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="usersBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script>
    $(function() {
        const urlUsersList = '<?= addslashes($urlUsersList) ?>';
        const urlBasePost = '<?= addslashes($urlBasePost) ?>';
        const urlDbxList = '<?= addslashes($urlDbxList) ?>';

        function loadUsers() {
            $.get(urlUsersList, function(res) {
                if (!res.ok) {
                    alert(res.msg || 'Load users failed');
                    return;
                }
                const tb = $('#usersBody').empty();
                res.data.forEach(u => {
                    const tr = $('<tr/>');
                    tr.append(`<td>${u.id}</td>`);
                    tr.append(`<td>${escapeHtml(u.name)}</td>`);
                    tr.append(`<td>${escapeHtml(u.email)}</td>`);
                    tr.append(`<td>${u.connected?'Yes':'No'}</td>`);
                    tr.append(`<td>
          <button class="btn btn-sm btn-outline-primary me-1 btn-edit" data-id="${u.id}" data-name="${escapeHtml(u.name)}" data-email="${escapeHtml(u.email)}">Edit</button>
          <button class="btn btn-sm btn-outline-danger btn-del" data-id="${u.id}">Delete</button>
        </td>`);
                    tb.append(tr);
                });
            }, 'json');
        }
        loadUsers();

        $('#btnReset').on('click', function() {
            $('#userForm')[0].reset();
            $('#userForm [name=id]').val('');
        });
        $('#usersBody').on('click', '.btn-edit', function() {
            $('#userForm [name=id]').val($(this).data('id'));
            $('#userForm [name=name]').val($(this).data('name'));
            $('#userForm [name=email]').val($(this).data('email'));
            $('#userForm [name=password]').val('');
        });
        $('#usersBody').on('click', '.btn-del', function() {
            if (!confirm('Delete this user?')) return;
            $.post(urlBasePost, {
                action: 'user_delete',
                id: $(this).data('id')
            }, function(res) {
                if (!res.ok) {
                    alert(res.msg || 'Delete failed');
                    return;
                }
                loadUsers();
            }, 'json');
        });
        $('#userForm').on('submit', function(e) {
            e.preventDefault();
            $.post(urlBasePost, $(this).serialize(), function(res) {
                if (!res.ok) {
                    alert(res.msg || 'Save failed');
                    return;
                }
                $('#btnReset').click();
                loadUsers();
            }, 'json');
        });

        function loadDropbox() {
            const grid = $('#dbxGrid');
            const tbody = $('#dbxListBody');
            if (!grid.length) return;

            $.get(urlDbxList, function(res) {
                grid.empty();
                tbody.empty();
                if (!res.ok) {
                    grid.html(`<div class="text-danger">${escapeHtml(res.msg||'Error')}</div>`);
                    $('#gridCount').text('0');
                    tbody.append(
                        `<tr><td colspan="3" class="text-danger">${escapeHtml(res.msg||'Error')}</td></tr>`
                        );
                    return;
                }
                const entries = res.data || [];
                $('#gridCount').text(entries.length);

                entries.forEach(e => {
                    if (e['.tag'] === 'folder') {
                        grid.append(`
            <div class="thumb" title="${escapeHtml(e.name)}">
              <div class="thumb-preview"><span class="folder-icon">📁</span></div>
              <div class="thumb-body"><p class="name">${escapeHtml(e.name)}</p><div class="meta">Folder · ${escapeHtml(e.path_lower)}</div></div>
            </div>`);
                    } else {
                        const isImg = /\.(png|jpe?g|gif|webp|bmp|svg)$/i.test(e.name);
                        const href = e.temp_link || '#';
                        const preview = (isImg && e.temp_link) ?
                            `<a href="${href}" target="_blank" rel="noopener"><img src="${e.temp_link}" alt="${escapeHtml(e.name)}"></a>` :
                            `<div class="p-3 text-center small text-muted">FILE</div>`;
                        grid.append(`
            <div class="thumb" title="${escapeHtml(e.name)}">
              <div class="thumb-preview">${preview}</div>
              <div class="thumb-body"><p class="name">${escapeHtml(e.name)}</p><div class="meta">File · ${escapeHtml(e.path_lower)}</div></div>
            </div>`);
                    }

                    const type = e['.tag'] === 'folder' ? 'Folder' : 'File';
                    const nameCell = e.temp_link ?
                        `<a href="${e.temp_link}" target="_blank" rel="noopener">${escapeHtml(e.name)}</a>` :
                        `${escapeHtml(e.name)}`;
                    tbody.append(
                        `<tr><td>${nameCell}</td><td>${type}</td><td>${escapeHtml(e.path_lower||'')}</td></tr>`
                        );
                });

                if (entries.length === 0) {
                    tbody.append('<tr><td colspan="3" class="text-muted">Empty</td></tr>');
                }
            }, 'json');
        }
        loadDropbox();

        $('#uploadForm').on('submit', function(e) {
            e.preventDefault();
            const fd = new FormData(this);
            $.ajax({
                url: urlBasePost,
                method: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                success: function(res) {
                    if (!res.ok) {
                        alert(res.msg || 'Upload failed');
                        return;
                    }
                    loadDropbox();
                    $('#uploadForm')[0].reset();
                }
            });
        });

        $('#createFolderForm').on('submit', function(e) {
            e.preventDefault();
            $.post(urlBasePost, $(this).serialize(), function(res) {
                if (!res.ok) {
                    alert(res.msg || 'Create folder failed');
                    return;
                }
                alert('Folder created!');
                loadDropbox();
                $('#createFolderForm')[0].reset();
            }, 'json');
        });

        $('#btnDisconnect').on('click', function() {
            if (!confirm('Disconnect Dropbox?')) return;
            $.post(urlBasePost, {
                action: 'dbx_disconnect'
            }, function(res) {
                if (!res.ok) {
                    alert(res.msg || 'Failed');
                    return;
                }
                location.reload();
            }, 'json');
        });

        function escapeHtml(s) {
            return String(s).replace(/[&<>"'`=\/]/g, function(c) {
                return {
                    '&': '&',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#39;',
                    '/': '&#x2F;',
                    '`': '&#x60;',
                    '=': '&#x3D;'
                } [c];
            });
        }
    });
    </script>
</body>

</html>