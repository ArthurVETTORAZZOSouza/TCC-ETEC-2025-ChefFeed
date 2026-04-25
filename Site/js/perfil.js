document.addEventListener('DOMContentLoaded', function() {
  // Ativar funcionalidade de seguir
  document.querySelectorAll('.follow-btn').forEach(btn => {
    btn.addEventListener('click', async function(e) {
      e.preventDefault();
      e.stopPropagation();

      const userId = this.getAttribute('data-user-id');
      const isFollowing = this.classList.contains('following');
      const action = isFollowing ? 'unfollow' : 'follow';
      const originalText = this.textContent;
      const originalClass = this.className;
      const followersCountEl = document.querySelector('.profile-stats span:nth-child(2) b');
      const originalCount = parseInt(followersCountEl?.textContent || "0");

      this.disabled = true;
      this.innerHTML = isFollowing ? 'Deixando de seguir...' : 'Seguindo...';

      try {
        const response = await fetch(`php/${action}.php`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ user_id: userId })
        });
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
          throw new Error('Resposta inválida do servidor');
        }
        const data = await response.json();
        if (data.error) throw new Error(data.error);

        this.classList.toggle('following');
        this.innerHTML = this.classList.contains('following') ? 'Seguindo' : 'Seguir';
        if (followersCountEl) {
          followersCountEl.textContent = data.new_count ||
            (action === 'follow' ? originalCount + 1 : originalCount - 1);
        }
      } catch (error) {
        this.className = originalClass;
        this.innerHTML = originalText;
        alert('Erro ao atualizar: ' + error.message);
      } finally {
        this.disabled = false;
      }
    });
  });

  // Efeito hover para o botão "Seguindo"
  document.querySelectorAll('.follow-btn.following').forEach(btn => {
    btn.addEventListener('mouseover', function() {
      if (this.classList.contains('following')) this.textContent = 'Deixar de seguir';
    });
    btn.addEventListener('mouseout', function() {
      if (this.classList.contains('following')) this.textContent = 'Seguindo';
    });
  });

  // Sidebar toggle
  const btn = document.querySelector("#btn");
  const sidebar = document.querySelector(".sidebar");
  if (btn && sidebar) {
    btn.addEventListener("click", () => {
      sidebar.classList.toggle("active");
    });
  }

  // Função para formatar o tempo
  function formatTime(dateTime) {
    const now = new Date();
    const postDate = new Date(dateTime);
    const diffInHours = Math.floor((now - postDate) / (1000 * 60 * 60));
    if (diffInHours < 1) {
      const diffInMinutes = Math.floor((now - postDate) / (1000 * 60));
      return `há ${diffInMinutes} minuto${diffInMinutes !== 1 ? 's' : ''}`;
    } else if (diffInHours < 24) {
      return `há ${diffInHours} hora${diffInHours !== 1 ? 's' : ''}`;
    } else {
      const diffInDays = Math.floor(diffInHours / 24);
      return `há ${diffInDays} dia${diffInDays !== 1 ? 's' : ''}`;
    }
  }

  // Função para carregar comentários
  function loadComments(postId) {
    fetch(`home.php?get_comments=1&post_id=${postId}`)
      .then(response => response.json())
      .then(comments => {
        const commentsList = document.getElementById('comments-list');
        commentsList.innerHTML = '';
        if (comments.error) {
          commentsList.innerHTML = '<p>Erro ao carregar comentários</p>';
          return;
        }
        if (comments.length === 0) {
          commentsList.innerHTML = '<p>Nenhum comentário ainda</p>';
          return;
        }
        comments.forEach(comment => {
          const commentItem = document.createElement('div');
          commentItem.className = 'comment-item';
          commentItem.innerHTML = `
            <img src="${comment.pp ? "../upload/" + comment.pp : "imgf/default-profile.png"}" alt="Foto" class="comment-user-pic">
            <div class="comment-content">
                <div class="comment-username">${comment.username}</div>
                <div class="comment-text">${comment.comment}</div>
                <div class="comment-time">${formatTime(comment.created_at)}</div>
            </div>
          `;
          commentsList.appendChild(commentItem);
        });
      })
      .catch(error => {
        console.error('Erro:', error);
        document.getElementById('comments-list').innerHTML = '<p>Erro ao carregar comentários</p>';
      });
  }

  // Abrir modal de comentários ao clicar em uma postagem
  document.querySelectorAll('.photo-item').forEach(item => {
    item.addEventListener('click', function(e) {
      if (e.target.closest('.post-actions') || e.target.closest('.overlay-stats')) return;
      const postId = this.getAttribute('data-post-id');
      const postImage = this.getAttribute('data-image');
      const postUsername = this.getAttribute('data-username');
      const postTitle = this.getAttribute('data-title');
      const postCaption = this.getAttribute('data-caption');
      const postUserPic = this.getAttribute('data-userpic');

      document.getElementById('comments-post-image').src = '../upload/posts/' + postImage;
      document.getElementById('comments-post-user-pic').src = postUserPic ? '../upload/' + postUserPic : 'imgf/default-profile.png';
      document.getElementById('comments-post-username').textContent = postUsername;
      document.getElementById('comments-post-title').textContent = postTitle || '';
      document.getElementById('comments-post-caption').textContent = postCaption || '';
      document.getElementById('comment-post-id').value = postId;

      const titleElement = document.getElementById('comments-post-title');
      if (postTitle && postTitle !== 'null' && postTitle.trim() !== '') {
        titleElement.textContent = postTitle;
        titleElement.style.display = 'block';
      } else {
        titleElement.style.display = 'none';
      }

      loadComments(postId);
      document.getElementById('comments-modal').style.display = 'flex';
    });
  });

  // Fechar modal de comentários
  document.querySelector('.close-comments-modal').addEventListener('click', function() {
    document.getElementById('comments-modal').style.display = 'none';
  });

  // Fechar modal de comentários ao clicar fora do conteúdo
  document.getElementById('comments-modal').addEventListener('click', function(e) {
    // Fecha apenas se o clique for no fundo do modal, não no conteúdo interno
    if (e.target === this) {
      this.style.display = 'none';
    }
  });

  // Mostrar/ocultar overlay ao passar o mouse
  document.querySelectorAll('.photo-item').forEach(item => {
    item.addEventListener('mouseenter', function() {
      this.querySelector('.photo-overlay').style.opacity = '1';
    });
    item.addEventListener('mouseleave', function() {
      this.querySelector('.photo-overlay').style.opacity = '0';
    });
  });

  // Adicionar comentário (apenas uma vez)
  const addCommentForm = document.getElementById('add-comment-form');
  if (addCommentForm) {
    addCommentForm.addEventListener('submit', function(e) {
      e.preventDefault();
      const postId = document.getElementById('comment-post-id').value;
      const commentInput = document.getElementById('comment-input');
      const comment = commentInput.value.trim();

      if (!comment) {
        alert('Por favor, digite um comentário antes de publicar');
        return;
      }

      const formData = new FormData();
      formData.append('add_comment', '1');
      formData.append('post_id', postId);
      formData.append('comment', comment);

      fetch('home.php', {
          method: 'POST',
          body: formData
        })
        .then(response => response.json())
        .then(data => {
          if (data.error) {
            throw new Error(data.error);
          }
          loadComments(postId);
          commentInput.value = '';
        })
        .catch(error => console.error('Erro:', error));
    });
  }

  // Função para curtir/descurtir
  function toggleLike(postId, likeBtn) {
    fetch('home.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'toggle_like=1&post_id=' + postId
      })
      .then(response => response.json())
      .then(data => {
        if (data.error) {
          console.error(data.error);
          return;
        }
        if (data.action === 'like') {
          likeBtn.classList.add('liked');
        } else {
          likeBtn.classList.remove('liked');
        }
        const likeCount = data.like_count;
        const likesElement = document.querySelector(`.photo-item[data-post-id="${postId}"] .overlay-stats span:nth-child(1)`);
        if (likesElement) {
          likesElement.textContent = `❤️ ${likeCount}`;
        }
      })
      .catch(error => console.error('Erro:', error));
  }

  // Adicionar evento de curtida aos botões
  document.querySelectorAll('.photo-item').forEach(item => {
    const likeBtn = item.querySelector('.overlay-stats span:nth-child(1)');
    if (likeBtn) {
      likeBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        const postId = item.getAttribute('data-post-id');
        toggleLike(postId, this);
      });
    }
  });

  // Editar post
  document.querySelectorAll('.edit-post-btn').forEach(btn => {
    btn.addEventListener('click', function(e) {
      e.stopPropagation();
      const postId = this.getAttribute('data-post-id');
      window.location.href = `edit_post.php?id=${postId}`;
    });
  });

  // Abrir modal de confirmação para deletar
  let postToDelete = null;
  document.querySelectorAll('.delete-post-btn').forEach(btn => {
    btn.addEventListener('click', function(e) {
      e.stopPropagation();
      postToDelete = this.getAttribute('data-post-id');
      document.getElementById('confirm-delete-modal').style.display = 'flex';
    });
  });

  // Cancelar deleção
  document.getElementById('cancel-delete-btn').addEventListener('click', function() {
    document.getElementById('confirm-delete-modal').style.display = 'none';
    postToDelete = null;
  });
  

  // Confirmar deleção
  document.getElementById('confirm-delete-btn').addEventListener('click', function() {
    if (!postToDelete) return;

    fetch('delete_post.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          post_id: postToDelete
        })
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          if (data.redirect_url) {
            window.location.href = data.redirect_url;
          } else {
            document.querySelector(`.photo-item[data-post-id="${postToDelete}"]`)?.remove();
            const postCount = document.querySelector('.profile-stats span:nth-child(1) b');
            if (postCount) {
              postCount.textContent = parseInt(postCount.textContent) - 1;
            }
          }
        }
        document.getElementById('confirm-delete-modal').style.display = 'none';
        postToDelete = null;
      });
  });

  // Fechar modal ao clicar fora
  window.addEventListener('click', function(e) {
    if (e.target === document.getElementById('confirm-delete-modal')) {
      document.getElementById('confirm-delete-modal').style.display = 'none';
      postToDelete = null;
    }
  });

  // MODAL DE CRIAÇÃO DE POST
  const createPostModal = document.getElementById('create-post-modal');
  const openCreatePostBtn = document.getElementById('create-post-link');
  const closeCreatePostBtn = document.getElementById('close-create-post-modal');

  if (openCreatePostBtn && createPostModal) {
    openCreatePostBtn.addEventListener('click', function(e) {
      e.preventDefault(); // Impede o scroll para o topo
      createPostModal.style.display = 'flex';
    });
  }
  if (closeCreatePostBtn && createPostModal) {
    closeCreatePostBtn.addEventListener('click', function() {
      createPostModal.style.display = 'none';
    });
  }
  // Fechar ao clicar fora do conteúdo
  if (createPostModal) {
    createPostModal.addEventListener('click', function(e) {
      if (e.target === this) {
        this.style.display = 'none';
      }
    });
  }

  // Prévia da imagem no modal de criação de post
  const postImageInput = document.getElementById('post_image');
  const previewImage = document.getElementById('preview-image');
  if (postImageInput && previewImage) {
    postImageInput.addEventListener('change', function() {
      const file = this.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
          previewImage.src = e.target.result;
          previewImage.style.display = 'block';
        };
        reader.readAsDataURL(file);
      } else {
        previewImage.src = '#';
        previewImage.style.display = 'none';
      }
    });
  }

  // Exemplo de função para abrir o modal de comentários
  function openCommentsModal(photoItem) {
    const postId = photoItem.getAttribute('data-post-id');
    const postImage = photoItem.getAttribute('data-image');
    const postUsername = photoItem.getAttribute('data-username');
    const postTitle = photoItem.getAttribute('data-title');
    const postCaption = photoItem.getAttribute('data-caption');
    const userPic = photoItem.getAttribute('data-userpic');
    const userPicPath = userPic && userPic !== '' ? '../upload/' + userPic : 'imgf/default-profile.png';

    document.getElementById('comments-post-image').src = '../upload/posts/' + postImage;
    document.getElementById('comments-post-user-pic').src = userPicPath;
    document.getElementById('comments-post-username').textContent = postUsername;
    document.getElementById('comments-post-title').textContent = postTitle || '';
    document.getElementById('comments-post-caption').textContent = postCaption || '';
    document.getElementById('comment-post-id').value = postId;

    const titleElement = document.getElementById('comments-post-title');
    if (postTitle && postTitle !== 'null' && postTitle.trim() !== '') {
      titleElement.textContent = postTitle;
      titleElement.style.display = 'block';
    } else {
      titleElement.style.display = 'none';
    }

    loadComments(postId);
    document.getElementById('comments-modal').style.display = 'flex';
  }
});

// Toggle dark mode
const darkToggle = document.getElementById('dark-mode-toggle');
if (darkToggle) {
  darkToggle.addEventListener('click', function(e) {
    e.preventDefault();
    document.body.classList.toggle('dark-mode');
    localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
  });

  // Carregar preferência salva
  if (localStorage.getItem('darkMode') === 'true') {
    document.body.classList.add('dark-mode');
  }
}


