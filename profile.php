<?php
require_once 'session.php';
require_once 'db.php';
if (!is_logged_in()) {
    header('Location: auth.php');
    exit;
}
$profile_user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : current_user_id();
$is_own_profile = ($profile_user_id == current_user_id());
$is_admin = is_admin();
$stmt = $pdo->prepare("SELECT username, email FROM users WHERE id = ?");
$stmt->execute([$profile_user_id]);
$user = $stmt->fetch();
if (!$user) {
    echo "Nie znaleziono użytkownika.";
    exit;
}
$avatar = null;
foreach (['jpg','jpeg','png','gif'] as $ext) {
    $path = "uploads/" . $profile_user_id . "/avatar.$ext";
    if (file_exists($path)) { $avatar = $path; break; }
}
if (!$avatar) {
    $avatar = "https://ui-avatars.com/api/?name=" . urlencode($user['username']) . "&background=0066cc&color=fff&size=64";
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Profil użytkownika</title>
    <link href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.2/dist/vapor/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>
<body class="bg-dark">
<div class="container py-5">
    <div class="card bg-dark text-light border-primary shadow-lg mb-4">
        <div class="card-body text-center">
            <img src="<?= $avatar ?>" alt="avatar" class="avatar mb-2" style="width:64px;height:64px;">
            <h3><?= htmlspecialchars($user['username']) ?></h3>
            <div class="text-muted mb-2"><?= htmlspecialchars($user['email']) ?></div>
            <?php if ($is_own_profile): ?>
              <a href="index.php" class="btn btn-secondary btn-sm">Galeria</a>
            <?php else: ?>
              <a href="index.php" class="btn btn-secondary btn-sm">Wróć do galerii</a>
            <?php endif; ?>
        </div>
    </div>
    <h4 class="text-light mb-3">Zdjęcia <?= htmlspecialchars($user['username']) ?></h4>
    <div class="row g-4" id="profile-gallery"></div>
    <div id="profile-pagination" class="d-flex justify-content-center mt-4"></div>
</div>
<div class="modal fade" id="imgModal" tabindex="-1" aria-labelledby="imgModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bg-primary text-white border border-primary">
            <div class="modal-body p-0">
                <img id="modalImg" src="" alt="" class="w-100 rounded" data-imageid="">
                <div id="modalDesc" class="p-3"></div>
                <div id="modalTags" class="px-3 pb-2"></div>
                <div id="votesArea" class="d-flex justify-content-center gap-2 mb-3">
                  <button class="btn btn-outline-success btn-sm d-flex align-items-center gap-1" id="likeBtn">
                    <i class="bi bi-hand-thumbs-up-fill"></i>
                    <span id="likeCount">0</span>
                  </button>
                  <button class="btn btn-outline-danger btn-sm d-flex align-items-center gap-1" id="dislikeBtn">
                    <i class="bi bi-hand-thumbs-down-fill"></i>
                    <span id="dislikeCount">0</span>
                  </button>
                </div>
                <div id="commentsArea" class="mb-3 px-3">
                  <h6 class="mb-2"><i class="bi bi-chat-dots me-1"></i>Komentarze:</h6>
                  <div id="commentsList" class="mb-3"></div>
                  <form id="commentForm" class="d-flex gap-2">
                    <textarea name="content" class="form-control" rows="2" placeholder="Dodaj komentarz..."></textarea>
                    <button type="submit" class="btn btn-primary btn-sm align-self-end">
                      <i class="bi bi-send-fill"></i>
                    </button>
                  </form>
                </div>
                <div class="text-center mb-3" id="imgModalButtons">
                  <button class="btn btn-success text-black btn-sm" id="downloadBtn" style="min-width:150px;">Pobierz</button>
                  <button class="btn btn-warning text-black btn-sm" id="upscaleBtn" style="min-width:150px;">Upscale</button>
                  <?php if ($is_own_profile || $is_admin): ?>
                  <button class="btn btn-danger text-black btn-sm" id="deleteBtn" style="min-width:150px;">Usuń</button>
                  <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="upscaleModal" tabindex="-1" aria-labelledby="upscaleModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content bg-dark text-light">
      <form id="upscaleForm">
        <div class="modal-header">
          <h5 class="modal-title">Upscaling obrazu</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <label>Wybierz rozdzielczość lub skalę:</label>
          <div class="mb-2">
            <select name="resolution" class="form-select" id="resolutionSelect">
              <option value="1280x720">1280x720</option>
              <option value="1920x1080">1920x1080</option>
              <option value="2560x1440">2560x1440</option>
              <option value="3840x2160">3840x2160</option>
              <option value="custom">Własna</option>
            </select>
          </div>
          <div id="customResolution" style="display:none;">
            <input type="number" name="width" class="form-control mb-1" placeholder="Szerokość">
            <input type="number" name="height" class="form-control mb-1" placeholder="Wysokość">
          </div>
          <div class="mb-2">
            <label for="scaleSelect">Skala upscalingu (opcjonalnie):</label>
            <select name="scale" class="form-select" id="scaleSelect">
              <option value="1">Brak (oryginał)</option>
              <option value="2">2x</option>
              <option value="4">4x</option>
              <option value="8">8x</option>
            </select>
          </div>
          <input type="hidden" name="image_path" id="upscaleImgPath" value="">
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-primary">Upscale</button>
        </div>
      </form>
      <div id="upscaleResult" class="text-center p-2"></div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
let profileCurrentPage = 1;
const PROFILE_IMAGES_PER_PAGE = 8;
const profileUserId = <?= intval($profile_user_id) ?>;
const isOwnProfile = <?= $is_own_profile ? 'true' : 'false' ?>;
const isAdmin = <?= $is_admin ? 'true' : 'false' ?>;
async function loadProfileGallery(page = 1) {
    profileCurrentPage = page;
    const res = await fetch(`profile_list.php?user_id=${profileUserId}&page=${page}&per_page=${PROFILE_IMAGES_PER_PAGE}`);
    const data = await res.json();
    const images = data.images || [];
    const total_pages = data.total_pages || 1;
    const gallery = document.getElementById('profile-gallery');
    gallery.innerHTML = '';
    if (images.length === 0) {
        gallery.innerHTML = `<div class="col-12 text-center text-muted pt-5">Brak zdjęć.</div>`;
    }
  images.forEach(img => {
  const MAX_TAGS = 5;
  const tags_preview = img.tags.slice(0, MAX_TAGS);
  const more_count = img.tags.length - MAX_TAGS;
  const col = document.createElement('div');
  col.className = 'col-12 col-sm-6 col-md-4 col-lg-3';
  col.innerHTML = `
    <div class="card gallery-card h-100 bg-primary text-light">
      <div class="position-relative overflow-hidden">
        <img src="${img.url}"
             alt="${img.desc}"
             class="card-img-top gallery-img"
             data-bs-toggle="modal" data-bs-target="#imgModal"
             data-url="${img.url}"
             data-desc="${img.desc}"
             data-tags='${JSON.stringify(img.tags)}'
             data-imageid="${img.image_id}"
             data-ownerid="${profileUserId}"
        >
      </div>
      <div class="card-body d-flex flex-column">
        <div class="card-text gallery-desc flex-grow-1" title="${img.desc}">${img.desc}</div>
      </div>
      <div class="card-footer">
        <div class="d-flex flex-wrap gap-1">
          ${tags_preview.map(t => `<span class="badge bg-secondary text-white">${t}</span>`).join('')}
          ${more_count > 0 ? `<span class="badge bg-danger text-white more-tags" style="cursor:pointer;" data-tags='${JSON.stringify(img.tags)}'>+${more_count}</span>` : ''}
        </div>
      </div>
    </div>
  `;
  gallery.appendChild(col);
});
  const pagination = document.getElementById('profile-pagination');
pagination.innerHTML = '';

if (total_pages > 1) {
    let html = `<nav aria-label="Profile pagination"><ul class="pagination pagination-sm mb-0">`;


    html += `
        <li class="page-item ${page === 1 ? 'disabled' : ''}">
            <button class="page-link" id="profilePrevBtn" aria-label="Poprzednia">
                <i class="bi bi-chevron-left"></i>
            </button>
        </li>
    `;


    let start = Math.max(1, page - 2);
    let end = Math.min(total_pages, page + 2);

    if (start > 1) {
        html += `<li class="page-item"><button class="page-link" data-page="1">1</button></li>`;
        if (start > 2) html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
    }
    for (let i = start; i <= end; i++) {
        html += `
            <li class="page-item ${i === page ? 'active' : ''}">
                <button class="page-link" data-page="${i}">${i}</button>
            </li>
        `;
    }
    if (end < total_pages) {
        if (end < total_pages - 1) html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
        html += `<li class="page-item"><button class="page-link" data-page="${total_pages}">${total_pages}</button></li>`;
    }


    html += `
        <li class="page-item ${page === total_pages ? 'disabled' : ''}">
            <button class="page-link" id="profileNextBtn" aria-label="Następna">
                <i class="bi bi-chevron-right"></i>
            </button>
        </li>
    `;

    html += `</ul></nav>`;
    pagination.innerHTML = html;


    if (page > 1) {
        document.getElementById('profilePrevBtn').onclick = () => loadProfileGallery(page - 1);
    }
    if (page < total_pages) {
        document.getElementById('profileNextBtn').onclick = () => loadProfileGallery(page + 1);
    }
    pagination.querySelectorAll('.page-link[data-page]').forEach(btn => {
        btn.onclick = () => {
            const selectedPage = parseInt(btn.getAttribute('data-page'));
            if (!isNaN(selectedPage) && selectedPage !== page) {
                loadProfileGallery(selectedPage);
            }
        }
    });
}
    gallery.querySelectorAll('.gallery-img').forEach(function(img) {
        img.onclick = function() {
            document.getElementById('modalImg').src = img.dataset.url;
            document.getElementById('modalDesc').textContent = img.dataset.desc;
            document.getElementById('modalImg').classList.remove('zoomed');
            document.getElementById('modalImg').dataset.imageid = img.dataset.imageid;
            const tags = JSON.parse(img.dataset.tags || '[]');
            let tagHtml = '';
            if (tags.length) {
                tagHtml = '<strong>Tagi:</strong> ' + tags.map(t => '<span class="badge bg-secondary text-white me-1">' + t + '</span>').join('');
            }
            document.getElementById('modalTags').innerHTML = tagHtml;
            document.getElementById('downloadBtn').onclick = function() {
                const a = document.createElement('a');
                a.href = img.dataset.url;
                a.download = img.dataset.url.split('/').pop();
                a.click();
            };
            document.getElementById('upscaleBtn').onclick = function() {
                const imgModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('imgModal'));
                imgModal.hide();
                openUpscaleModal(img.dataset.url);
            };
            if (isOwnProfile || isAdmin) {
                document.getElementById('deleteBtn').onclick = async function() {
                    if (!confirm("Czy na pewno chcesz usunąć to zdjęcie?")) return;
                    const formData = new FormData();
                    formData.append('action', 'delete');
                    formData.append('image_id', img.dataset.imageid);
                    formData.append('owner_id', img.dataset.ownerid);
                    formData.append('img_name', img.src.split('/').pop());
                    const res = await fetch('delete_image.php', { method: 'POST', body: formData });
                    const result = await res.json();
                    if (result.success) {
                        const imgModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('imgModal'));
                        imgModal.hide();
                        loadProfileGallery(profileCurrentPage);
                    } else {
                        alert(result.error || "Błąd usuwania zdjęcia.");
                    }
                };
            }
            loadVotes(img.dataset.imageid);
            loadComments(img.dataset.imageid);
        };
    });
    gallery.querySelectorAll('.more-tags').forEach(function(span) {
        span.addEventListener('click', function(e) {
            var card = span.closest('.gallery-card');
            var img = card.querySelector('.gallery-img');
            if (img) img.click();
        });
    });
}
document.addEventListener('DOMContentLoaded', function() {
    const modalImg = document.getElementById('modalImg');
    modalImg.addEventListener('click', function() {
        modalImg.classList.toggle('zoomed');
    });
    const imgModal = document.getElementById('imgModal');
    imgModal.addEventListener('hidden.bs.modal', function() {
        modalImg.classList.remove('zoomed');
        document.getElementById('modalTags').innerHTML = '';
        document.getElementById('commentsList').innerHTML = '';
        document.getElementById('commentForm').reset();
    });
    loadProfileGallery(1);
});
document.getElementById('resolutionSelect').addEventListener('change', function() {
    var custom = document.getElementById('customResolution');
    if (this.value === 'custom') {
        custom.style.display = 'block';
    } else {
        custom.style.display = 'none';
    }
});
function openUpscaleModal(imagePath) {
    document.getElementById('upscaleImgPath').value = imagePath;
    document.getElementById('upscaleResult').innerHTML = '';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('upscaleModal')).show();
}
document.getElementById('upscaleForm').onsubmit = async function(e) {
    e.preventDefault();
    const form = e.target;
    const data = new FormData(form);
    let width = 0, height = 0;
    if (data.get('resolution') && data.get('resolution') !== 'custom') {
        [width, height] = data.get('resolution').split('x');
        data.set('width', width);
        data.set('height', height);
    }
    let upscaleResult = document.getElementById('upscaleResult');
    upscaleResult.innerHTML = '<div class="spinner-border text-info"></div> Upscalowanie...';
    try {
        const res = await fetch('cloudinary_upscale.php', { method: 'POST', body: data });
        const result = await res.json();
        if (result.success) {
            upscaleResult.innerHTML = `<a href="${result.url}" target="_blank"><img src="${result.url}" class="img-fluid rounded mb-2"></a>
            <div><a href="${result.url}" class="btn btn-success" target="_blank">Pobierz obraz</a></div>`;
        } else {
            upscaleResult.innerHTML = `<div class="text-danger">${result.error}</div>`;
        }
    } catch (err) {
        upscaleResult.innerHTML = '<div class="text-danger">Błąd upscalowania</div>';
    }
};

function loadVotes(imageId) {
  fetch('get_votes.php?image_id=' + imageId)
    .then(res => res.json())
    .then(data => {
      document.getElementById('likeCount').textContent = data.likes;
      document.getElementById('dislikeCount').textContent = data.dislikes;
    });
}
document.getElementById('likeBtn').onclick = function() {
  const imageId = document.getElementById('modalImg').dataset.imageid;
  fetch('vote.php', { method: 'POST', body: new URLSearchParams({image_id: imageId, vote: 1}) })
    .then(() => loadVotes(imageId));
};
document.getElementById('dislikeBtn').onclick = function() {
  const imageId = document.getElementById('modalImg').dataset.imageid;
  fetch('vote.php', { method: 'POST', body: new URLSearchParams({image_id: imageId, vote: -1}) })
    .then(() => loadVotes(imageId));
};
function loadComments(imageId) {
  fetch('comments.php?image_id=' + imageId)
    .then(res => res.json())
    .then(data => {
      const list = document.getElementById('commentsList');
      list.innerHTML = '';
      data.comments.forEach(c => {
        list.innerHTML += `
          <div class="d-flex align-items-start mb-2">
            <i class="bi bi-person-circle me-2 fs-5 text-primary"></i>
            <div>
              <span class="fw-bold">${c.username}</span>
              <span class="text-muted small ms-2">${c.created_at}</span><br>
              <span>${c.content}</span>
            </div>
          </div>
        `;
      });
    });
}
document.getElementById('commentForm').onsubmit = function(e) {
  e.preventDefault();
  const imageId = document.getElementById('modalImg').dataset.imageid;
  const content = this.content.value;
  fetch('comments.php', { method: 'POST', body: new URLSearchParams({image_id: imageId, content}) })
    .then(() => {
      this.reset();
      loadComments(imageId);
    });
};
</script>
</body>
</html>