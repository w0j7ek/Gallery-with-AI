<?php
require_once 'session.php';
if (!is_logged_in()) {
    header('Location: auth.php');
    exit;
}
require_once 'db.php';

$carousel_images = [];
$stmt = $pdo->query("
    SELECT images.*, users.username 
    FROM images 
    JOIN users ON images.user_id = users.id 
    WHERE images.is_public = 1 AND images.is_avatar = 0
    ORDER BY RAND()
    LIMIT 5
");
$carousel_images_db = $stmt->fetchAll();
foreach ($carousel_images_db as $img) {
    $avatar = null;
    foreach (['jpg','jpeg','png','gif'] as $ext) {
        $path = "uploads/{$img['user_id']}/avatar.$ext";
        if (file_exists($path)) { $avatar = $path; break; }
    }
    if (!$avatar) {
        $avatar = "https://ui-avatars.com/api/?name=" . urlencode($img['username']) . "&background=0066cc&color=fff&size=64";
    }
    $carousel_images[] = [
        'url' => "uploads/{$img['user_id']}/{$img['image_name']}",
        'desc' => $img['description'],
        'username' => $img['username'],
        'avatar' => $avatar
    ];
}

$avatar = null;
foreach (['jpg','jpeg','png','gif'] as $ext) {
    $path = "uploads/" . current_user_id() . "/avatar.$ext";
    if (file_exists($path)) { $avatar = $path; break; }
}
if (!$avatar) {
    $avatar = "https://ui-avatars.com/api/?name=" . urlencode(current_username()) . "&background=0066cc&color=fff&size=32";
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <title>Galeria</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.2/dist/vapor/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="styles.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold fs-4" href="#">Galeria</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNavbar">
      <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center gap-lg-2">
        <li class="nav-item">
          <a href="index.php" class="nav-link"><i class="bi bi-images me-1"></i>Galeria</a>
        </li>
        <li class="nav-item">
          <a href="generate.php" class="nav-link"><i class="bi bi-magic me-1"></i>AI Gen</a>
        </li>
        <li class="nav-item">
          <button class="btn btn-danger btn-sm ms-lg-2" data-bs-toggle="modal" data-bs-target="#uploadModal">
            <i class="bi bi-cloud-upload me-1"></i>Dodaj zdjęcie
          </button>
        </li>
        <li class="nav-item dropdown ms-lg-2">
          <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
            <img src="<?= $avatar ?>" alt="avatar" class="avatar me-2" style="width:32px;height:32px;">
            <span><?= htmlspecialchars(current_username()) ?></span>
            <?= is_admin() ? ' <span class="badge bg-info ms-1">admin</span>' : '' ?>
          </a>
          <ul class="dropdown-menu dropdown-menu-end bg-dark text-light border-primary mt-2" aria-labelledby="userDropdown">
            <li>
              <a class="dropdown-item" href="profile.php">
                <i class="bi bi-person-circle me-2"></i>Mój profil
              </a>
            </li>
            <li>
              <button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#avatarModal">
                <i class="bi bi-pencil-square me-2"></i>Zmień avatar
              </button>
            </li>
            <li>
              <a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Wyloguj</a>
            </li>
          </ul>
        </li>
      </ul>
    </div>
  </div>
</nav>
<div class="container">
   <div class="my-4">
  <div id="randomCarousel" class="carousel slide shadow-lg border border-primary rounded" data-bs-ride="carousel">
    <div class="carousel-inner">
      <?php foreach ($carousel_images as $i => $img): ?>
        <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>" style="height:350px; position:relative;">
          <img src="<?= htmlspecialchars($img['url']) ?>"
               class="d-block w-100 h-100"
               alt="<?= htmlspecialchars($img['desc']) ?>"
               style="object-fit:cover;">
          <div class="carousel-caption-custom">
            <h5><?= htmlspecialchars($img['desc']) ?></h5>
            <div class="d-flex align-items-center justify-content-center" style="gap:8px;">
              <img src="<?= $img['avatar'] ?>" class="avatar me-2" style="width:32px; height:32px;">
              <span><?= htmlspecialchars($img['username']) ?></span>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <button class="carousel-control-prev" type="button" data-bs-target="#randomCarousel" data-bs-slide="prev">
      <span class="carousel-control-prev-icon"></span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#randomCarousel" data-bs-slide="next">
      <span class="carousel-control-next-icon"></span>
    </button>
  </div>
</div>
  <?php if (isset($_GET['avatar_error'])): ?>
    <div class="alert alert-danger py-1 mb-2">Nieprawidłowy format pliku avatara!</div>
  <?php endif; ?>
  <div class="modal fade" id="avatarModal" tabindex="-1" aria-labelledby="avatarModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content bg-dark text-light border border-primary">
        <form action="upload_avatar.php" method="post" enctype="multipart/form-data">
          <div class="modal-header border-0">
            <h5 class="modal-title" id="avatarModalLabel">Zmień avatar</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Zamknij"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3 text-center">
              <img src="<?= $avatar ?>" alt="avatar" class="avatar mb-2" style="width:64px;height:64px;">
            </div>
            <input type="file" name="avatar" accept="image/*" class="form-control bg-dark text-light border-secondary" required>
            <div class="form-text text-light">Obsługiwane formaty: jpg, jpeg, png, gif.</div>
          </div>
          <div class="modal-footer border-0">
            <button type="submit" class="btn btn-outline-light">Zmień avatar</button>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Anuluj</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <div class="modal fade" id="uploadModal" tabindex="-1" aria-labelledby="uploadModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content bg-dark text-light border-primary">
        <form id="uploadForm" enctype="multipart/form-data" autocomplete="off">
          <div class="modal-header border-0">
            <h5 class="modal-title" id="uploadModalLabel">Dodaj zdjęcie</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Zamknij"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label for="desc" class="form-label">Opis zdjęcia</label>
              <input type="text" name="desc" id="desc" class="form-control" required>
            </div>
            <div class="mb-3">
              <label for="image" class="form-label">Plik zdjęcia</label>
              <input type="file" name="image" id="image" class="form-control" accept="image/*" required>
            </div>
            <div class="mb-3 form-check">
              <input type="checkbox" class="form-check-input" name="is_public" id="is_public" checked>
              <label class="form-check-label" for="is_public">Zdjęcie publiczne</label>
            </div>
          </div>
          <div class="modal-footer border-0">
            <button type="submit" class="btn btn-primary w-100" id="uploadBtn">Dodaj</button>
          </div>
        </form>
        <div id="errorMsg" class="text-danger text-center mt-2"></div>
        <div id="uploadLoader" class="text-center py-2" style="display:none;">
          <div class="spinner-border text-info" role="status">
            <span class="visually-hidden">Ładowanie...</span>
          </div>
          <div>Przesyłanie zdjęcia i generowanie tagów...</div>
        </div>
      </div>
    </div>
  </div>
  <div class="modal fade" id="tagsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content bg-dark text-light">
        <form id="tagsForm">
          <div class="modal-header">
            <h5 class="modal-title">Podaj tagi dla zdjęcia</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <label for="tagsInput">Tagi (oddziel przecinkami):</label>
            <input type="text" id="tagsInput" name="tags" class="form-control" autocomplete="off">
            <div id="tagsLoader" class="text-center py-2" style="display:none;">
              <div class="spinner-border text-info" role="status">
                <span class="visually-hidden">Ładowanie...</span>
              </div>
              <div>Zapisywanie tagów...</div>
            </div>
            <div id="tagsErrorMsg" class="text-danger text-center mt-2"></div>
          </div>
          <div class="modal-footer">
            <button type="submit" class="btn btn-primary" id="tagsBtn">Zatwierdź tagi</button>
          </div>
        </form>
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
  <div class="gallery-header">
    <h1>Galeria Obrazów</h1>
  </div>
  <div id="gallery" class="row g-4"></div>
  <div id="pagination" class="d-flex justify-content-center mt-4"></div>
</div>
<div class="modal fade" id="imgModal" tabindex="-1" aria-labelledby="imgModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content bg-primary text-white border border-primary">
      <div class="modal-body p-0">
        <div class="d-flex align-items-center p-3 pb-1">
          <a id="modalUserLink" href="#" class="d-flex align-items-center text-white text-decoration-none">
            <img id="modalAvatar" src="" alt="avatar" class="avatar me-2" style="width:40px;height:40px;">
            <span id="modalUsername" style="font-size:1.2em;"></span>
          </a>
        </div>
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
          <button class="btn btn-success btn-sm text-black" id="downloadBtn" style="min-width:150px;">Pobierz</button>
          <button class="btn btn-warning btn-sm text-black" id="upscaleBtn" style="min-width:150px;">Upscale</button>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
let currentPage = 1;
const IMAGES_PER_PAGE = 8;

async function loadGallery(page = 1) {
  currentPage = page;
  const res = await fetch('list.php?page=' + page + '&per_page=' + IMAGES_PER_PAGE);
  const data = await res.json();
  const images = data.images || [];
  const total_pages = data.total_pages || 1;
  const gallery = document.getElementById('gallery');
  gallery.innerHTML = '';
  if (images.length === 0) {
    gallery.innerHTML = `<div class="col-12 text-center text-muted pt-5">Brak publicznych zdjęć do wyświetlenia.</div>`;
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
        <img src="${img.url}" alt="${img.desc}" class="card-img-top gallery-img"
          data-bs-toggle="modal" data-bs-target="#imgModal"
          data-url="${img.url}" data-desc="${img.desc}"
          data-username="${img.username}" data-ownerid="${img.user_id}"
          data-avatar="${img.avatar}" data-tags='${JSON.stringify(img.tags)}'
          data-imageid="${img.image_id}">
        <div class="image-user-info">
          <img src="${img.avatar}" class="avatar">
          <span class="small">${img.username}</span>
        </div>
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
  const pagination = document.getElementById('pagination');
pagination.innerHTML = '';

if (total_pages > 1) {
    let html = `<nav aria-label="Galeria pagination"><ul class="pagination pagination-sm mb-0">`;


    html += `
        <li class="page-item ${page === 1 ? 'disabled' : ''}">
            <button class="page-link" id="prevBtn" aria-label="Poprzednia">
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
            <button class="page-link" id="nextBtn" aria-label="Następna">
                <i class="bi bi-chevron-right"></i>
            </button>
        </li>
    `;

    html += `</ul></nav>`;
    pagination.innerHTML = html;


    if (page > 1) {
        document.getElementById('prevBtn').onclick = () => loadGallery(page - 1);
    }
    if (page < total_pages) {
        document.getElementById('nextBtn').onclick = () => loadGallery(page + 1);
    }
    pagination.querySelectorAll('.page-link[data-page]').forEach(btn => {
        btn.onclick = () => {
            const selectedPage = parseInt(btn.getAttribute('data-page'));
            if (!isNaN(selectedPage) && selectedPage !== page) {
                loadGallery(selectedPage);
            }
        }
    });
}
  gallery.querySelectorAll('.gallery-img').forEach(img => {
    img.onclick = function() {
      document.getElementById('modalImg').src = img.dataset.url;
      document.getElementById('modalDesc').textContent = img.dataset.desc;
      document.getElementById('modalImg').classList.remove('zoomed');
      document.getElementById('modalUsername').textContent = img.dataset.username;
      document.getElementById('modalAvatar').src = img.dataset.avatar;
      document.getElementById('modalUserLink').href = "profile.php?user_id=" + img.dataset.ownerid;
      document.getElementById('modalImg').dataset.imageid = img.dataset.imageid;
      const tags = JSON.parse(img.dataset.tags || '[]');
      let tagHtml = '';
      if(tags.length) {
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
      loadVotes(img.dataset.imageid);
      loadComments(img.dataset.imageid);
    };
  });
  gallery.querySelectorAll('.more-tags').forEach(function(span) {
    span.addEventListener('click', function(e) {
      var card = span.closest('.gallery-card');
      var img = card.querySelector('.gallery-img');
      if(img) img.click();
    });
  });
}
document.getElementById('uploadForm').onsubmit = async function(e) {
  e.preventDefault();
  document.getElementById('errorMsg').textContent = '';
  document.getElementById('uploadLoader').style.display = 'block';
  document.getElementById('uploadBtn').disabled = true;
  const formData = new FormData(this);
  let result = {};
  try {
    const res = await fetch('upload.php', { method: 'POST', body: formData });
    result = await res.json();
  } catch {
    result = {success: false, error: 'Błąd uploadu'};
  }
  document.getElementById('uploadLoader').style.display = 'none';
  document.getElementById('uploadBtn').disabled = false;
  if (!result.success) {
    document.getElementById('errorMsg').textContent = result.error || 'Błąd uploadu';
  } else {
    this.reset();
    var modal = bootstrap.Modal.getInstance(document.getElementById('uploadModal'));
    if (modal) modal.hide();
    document.getElementById('tagsInput').value = result.tags && result.tags.length ? result.tags.join(', ') : '';
    document.getElementById('tagsForm').dataset.imageId = result.image_id;
    document.getElementById('tagsErrorMsg').textContent = '';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('tagsModal')).show();
    if (!result.tags || !result.tags.length) {
      document.getElementById('tagsErrorMsg').textContent = 'Nie udało się wygenerować tagów. Możesz wpisać je ręcznie.';
    }
  }
};
document.getElementById('tagsForm').onsubmit = async function(e) {
  e.preventDefault();
  document.getElementById('tagsErrorMsg').textContent = '';
  document.getElementById('tagsLoader').style.display = 'block';
  document.getElementById('tagsBtn').disabled = true;
  const tagsText = document.getElementById('tagsInput').value;
  const imageId = this.dataset.imageId;
  const formData = new FormData();
  formData.append('image_id', imageId);
  formData.append('tags', tagsText);
  let result = {};
  try {
    const res = await fetch('add_tags.php', { method: 'POST', body: formData });
    result = await res.json();
  } catch {
    result = {success: false, error: 'Błąd dodawania tagów.'};
  }
  document.getElementById('tagsLoader').style.display = 'none';
  document.getElementById('tagsBtn').disabled = false;
  if(result.success) {
    bootstrap.Modal.getOrCreateInstance(document.getElementById('tagsModal')).hide();
    loadGallery(currentPage);
  } else {
    document.getElementById('tagsErrorMsg').textContent = result.error || "Błąd dodawania tagów.";
  }
};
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
  loadGallery(1);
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