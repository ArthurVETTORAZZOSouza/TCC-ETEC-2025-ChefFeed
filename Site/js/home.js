document.addEventListener('DOMContentLoaded', function () {
    // Elementos do modal de criação
    const createModal = document.getElementById('create-post-modal');
    const imageSelectionSection = document.getElementById('image-selection-section');
    const captionSection = document.getElementById('caption-section');
    const nextBtn = document.getElementById('next-btn');
    const shareBtn = document.getElementById('share-post-btn');
    const closeModal = document.querySelector('.close-modal');
    const fileInput = document.getElementById('file-input');
    const selectFileBtn = document.getElementById('select-file-btn');
    const dropArea = document.getElementById('drop-area');
    const imagePreview = document.getElementById('selected-image-preview');
    const postCaption = document.getElementById('post-caption');
    const charCount = document.getElementById('char-count');

    // Abrir modal quando clicar em "Criar"
    document.querySelector('.nav_list li:nth-child(2) a').addEventListener('click', function (e) {
        e.preventDefault();
        createModal.style.display = 'flex';
        resetModal();
    });

    // Fechar modal
    closeModal.addEventListener('click', function () {
        createModal.style.display = 'none';
    });

    // Resetar modal
    function resetModal() {
        imageSelectionSection.style.display = 'block';
        captionSection.style.display = 'none';
        nextBtn.disabled = true;
        nextBtn.classList.remove('active');
        fileInput.value = '';
        imagePreview.src = '';
        postCaption.value = '';
        charCount.textContent = '0';
    }

    // Selecionar arquivo
    selectFileBtn.addEventListener('click', function () {
        fileInput.click();
    });

    fileInput.addEventListener('change', function () {
        if (fileInput.files.length > 0) {
            handleFileSelection(fileInput.files[0]);
        }
    });

    // Drag and drop
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        dropArea.addEventListener(eventName, preventDefaults, false);
    });

    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }

    ['dragenter', 'dragover'].forEach(eventName => {
        dropArea.addEventListener(eventName, highlight, false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
        dropArea.addEventListener(eventName, unhighlight, false);
    });

    function highlight() {
        dropArea.classList.add('highlight');
    }

    function unhighlight() {
        dropArea.classList.remove('highlight');
    }

    dropArea.addEventListener('drop', function (e) {
        const dt = e.dataTransfer;
        const file = dt.files[0];
        if (file && file.type.match('image.*')) {
            handleFileSelection(file);
        }
    });

    // Manipular seleção de arquivo
    function handleFileSelection(file) {
        const reader = new FileReader();
        reader.onload = function (e) {
            imagePreview.src = e.target.result;
            nextBtn.disabled = false;
            nextBtn.classList.add('active');
        };
        reader.readAsDataURL(file);
    }

    // Botão Avançar
    nextBtn.addEventListener('click', function () {
        if (!nextBtn.disabled) {
            imageSelectionSection.style.display = 'none';
            captionSection.style.display = 'block';
        }
    });

    // Contador de caracteres
    postCaption.addEventListener('input', function () {
        charCount.textContent = postCaption.value.length;
    });

    // Compartilhar post
    shareBtn.addEventListener('click', function (e) {
        e.preventDefault();
        if (fileInput.files.length > 0) {
            document.getElementById('post-form').submit();
        }
    });

    // Mostrar/ocultar menu de opções
    document.querySelectorAll('.options-btn').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            const menu = this.nextElementSibling;
            document.querySelectorAll('.options-menu').forEach(m => {
                if (m !== menu) m.style.display = 'none';
            });
            menu.style.display = menu.style.display === 'flex' ? 'none' : 'flex';
        });
    });

    // Fechar menus quando clicar fora
    document.addEventListener('click', function () {
        document.querySelectorAll('.options-menu').forEach(menu => {
            menu.style.display = 'none';
        });
    });

    // Abrir modal de edição
    document.querySelectorAll('.edit-post-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const postId = this.getAttribute('data-post-id');
            const post = document.querySelector(`.post[data-post-id="${postId}"]`);
            const caption = post.querySelector('.post-text').textContent.replace(post.querySelector('.post-text strong').textContent, '').trim();
            const imageSrc = post.querySelector('.post-image').src;
            const title = post.querySelector('.post-title') ? post.querySelector('.post-title').textContent : '';

            document.getElementById('edit-post-title').value = title;
            document.getElementById('edit-post-id').value = postId;
            document.getElementById('edit-post-caption').value = caption;
            document.getElementById('edit-post-image').src = imageSrc;

            document.getElementById('edit-post-modal').style.display = 'flex';
        });
    });

    // Fechar modal de edição
    document.querySelector('.close-edit-modal').addEventListener('click', function () {
        document.getElementById('edit-post-modal').style.display = 'none';
    });
});


// Função para lidar com curtidas
document.querySelectorAll('.like-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        const postId = this.getAttribute('data-post-id');
        const likeBtn = this;
        const postLikes = this.closest('.post-content').querySelector('.post-likes');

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

                // Atualizar aparência do botão
                if (data.action === 'like') {
                    likeBtn.classList.add('liked');
                } else {
                    likeBtn.classList.remove('liked');
                }

                // Atualizar contador de curtidas
                const likeCount = data.like_count;
                if (likeCount === 0) {
                    postLikes.textContent = 'Nenhuma curtida';
                } else if (likeCount === 1) {
                    postLikes.textContent = 'Curtido por 1 pessoa';
                } else {
                    postLikes.textContent = `Curtido por ${likeCount} pessoas`;
                }
            })
            .catch(error => console.error('Erro:', error));
    });
});


// Adicione este código ao script existente

// Abrir modal de comentários
document.querySelectorAll('.action-btn .bx-message-rounded').forEach(btn => {
    btn.closest('.action-btn').addEventListener('click', function () {
        const post = this.closest('.post');
        const postId = post.getAttribute('data-post-id');
        const postImage = post.querySelector('.post-image').src;
        const postUserPic = post.querySelector('.post-profile-pic').src;
        const postUsername = post.querySelector('.post-username').textContent;
        const postCaption = post.querySelector('.post-text').textContent.replace(postUsername, '').trim();

        // Preencher informações do post no modal
        document.getElementById('comments-post-image').src = postImage;
        document.getElementById('comments-post-user-pic').src = postUserPic;
        document.getElementById('comments-post-username').textContent = postUsername;
        document.getElementById('comments-post-caption').textContent = postCaption;
        document.getElementById('comment-post-id').value = postId;

        // Carregar comentários
        loadComments(postId);

        // Exibir modal
        document.getElementById('comments-modal').style.display = 'flex';
    });
});

// Fechar modal de comentários
document.querySelector('.close-comments-modal').addEventListener('click', function () {
    document.getElementById('comments-modal').style.display = 'none';
});

// Fechar modal de comentários ao clicar fora do conteúdo
document.getElementById('comments-modal').addEventListener('click', function (e) {
    if (e.target === this) {
        this.style.display = 'none';
    }
});

// Carregar comentários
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

            // Pegue o id do usuário logado e do dono do post
            const loggedUserId = window.loggedUserId; // Defina isso no seu template PHP
            const postOwnerId = window.commentsPostOwnerId; // Defina isso ao abrir o modal

            comments.forEach(comment => {
                const commentItem = document.createElement('div');
                commentItem.className = 'comment-item';

                const profilePic = comment.pp ? "../upload/" + comment.pp : "imgf/default-profile.png";

                commentItem.innerHTML = `
                    <img src="${profilePic}" alt="Foto de perfil" class="comment-user-pic">
                    <div class="comment-content">
                        <div class="comment-username">${comment.username}</div>
                        <div class="comment-text">${comment.comment}</div>
                        <div class="comment-time">${formatTime(comment.created_at)}</div>
                    </div>
                `;

                // Adiciona botão de exclusão se for o dono do comentário ou do post
                if (
                    String(comment.user_id) === String(loggedUserId) ||
                    String(postOwnerId) === String(loggedUserId)
                ) {
                    const deleteBtn = document.createElement('button');
                    deleteBtn.className = 'delete-comment-btn';
                    deleteBtn.textContent = 'Excluir';
                    deleteBtn.style.marginLeft = '10px';
                    deleteBtn.onclick = function() {
                        if (confirm('Deseja excluir este comentário?')) {
                            deleteComment(comment.id, commentItem);
                        }
                    };
                    commentItem.querySelector('.comment-content').appendChild(deleteBtn);
                }

                commentsList.appendChild(commentItem);
            });
        })
        .catch(error => {
            console.error('Erro:', error);
            document.getElementById('comments-list').innerHTML = '<p>Erro ao carregar comentários</p>';
        });
}

// Formatar data/hora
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

// Atualize a função que lida com o envio de comentários
document.getElementById('add-comment-form').addEventListener('submit', function (e) {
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

    const submitBtn = document.querySelector('.post-comment-btn');
    submitBtn.disabled = true;
    submitBtn.textContent = 'Publicando...';

    fetch('home.php', {
        method: 'POST',
        body: formData
    })
        .then(response => {
            if (!response.ok) {
                return response.json().then(err => {
                    throw err;
                });
            }
            return response.json();
        })
        .then(data => {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Publicar';

            if (data.error) {
                alert(data.error);
                return;
            }
            let profilePicHtml = '';
            if (data.pp) {
                profilePicHtml = `<img src="../upload/${data.pp}" alt="Foto de perfil" class="comment-user-pic">`;
            }

            const commentItem = document.createElement('div');
            commentItem.className = 'comment-item';
            commentItem.innerHTML = `
                ${profilePicHtml}
                <div class="comment-content">
                    <div class="comment-username">${data.username}</div>
                    <div class="comment-row">
                        <span class="comment-text">${data.comment}</span>
                        ${
                            (String(window.loggedUserId) === String(data.user_id) ||
                             String(window.commentsPostOwnerId) === String(window.loggedUserId))
                            ? `<button class="delete-comment-btn" data-comment-id="${data.comment_id}">Excluir</button>`
                            : ''
                        }
                    </div>
                    <div class="comment-time">agora mesmo</div>
                </div>
            `;

            // Adicione o evento de exclusão ao botão recém-criado
            const deleteBtn = commentItem.querySelector('.delete-comment-btn');
            if (deleteBtn) {
                deleteBtn.addEventListener('click', function() {
                    if (confirm('Deseja excluir este comentário?')) {
                        deleteComment(data.comment_id, commentItem);
                    }
                });
            }

            const commentsList = document.getElementById('comments-list');
            commentsList.insertBefore(commentItem, commentsList.firstChild);
            document.getElementById('comment-input').value = '';
        })
        .catch(error => {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Publicar';
            alert('Erro ao adicionar comentário');
            console.error(error);
        });
});

// Adicione este evento para controlar a aparência do botão
document.getElementById('comment-input').addEventListener('input', function () {
    const comment = this.value.trim();
    const submitBtn = document.querySelector('.post-comment-btn');

    if (comment.length > 0) {
        submitBtn.style.opacity = '1';
        submitBtn.style.cursor = 'pointer';
    } else {
        submitBtn.style.opacity = '0.5';
        submitBtn.style.cursor = 'default';
    }
});


document.querySelectorAll('.save-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const postId = this.getAttribute('data-post-id');
        const button = this; // Guardamos a referência ao botão

        fetch('home.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'toggle_save=1&post_id=' + postId
        })
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                console.error(data.error);
                return;
            }

            // Use os nomes corretos dos campos
            const commentsList = document.querySelector(`#comments-list-${data.post_id}`) || document.querySelector('.comments-list');
            if (commentsList) {
                const commentItem = document.createElement('div');
                commentItem.className = 'comment-item';
                commentItem.innerHTML = `
                    <img src="upload/profile/${data.pp}" alt="Foto de perfil" class="comment-pp">
                    <span class="comment-username">${data.username}</span>
                    <span class="comment-text">${data.comment}</span>
                    <span class="comment-date">${data.created_at}</span>
                `;
                commentsList.prepend(commentItem);
            }
        })
        .catch(error => console.error('Erro: ', error));
    });
});
document.addEventListener('DOMContentLoaded', function() {
    const searchBar = document.getElementById('search-bar');
    const searchResults = document.getElementById('search-results');
    
    // Função para pesquisar usuários com debounce
    let searchTimeout;
    function searchUsers(query) {
        clearTimeout(searchTimeout);
        
        if (query.length < 1) {
            searchResults.innerHTML = '';
            searchResults.style.display = 'none';
            return;
        }
        
        searchTimeout = setTimeout(() => {
            fetch(`home.php?search=${encodeURIComponent(query)}`)
                .then(response => {
                    if (!response.ok) throw new Error('Erro na resposta');
                    return response.json();
                })
                .then(data => {
                    if (data.error) throw new Error(data.error);
                    
                    searchResults.innerHTML = '';
                    
                    if (data.length === 0) {
                        const noResults = document.createElement('div');
                        noResults.className = 'search-result-item no-results';
                        noResults.textContent = 'Nenhum usuário encontrado';
                        searchResults.appendChild(noResults);
                    } else {
                        data.forEach(user => {
                            const resultItem = document.createElement('a');
                            resultItem.className = 'search-result-item';
                            resultItem.href = `perfil.php?id=${user.id}`;
                            
                            const userPic = document.createElement('img');
                            userPic.src = user.pp ? `../upload/${user.pp}` : 'imgf/default-profile.png';
                            userPic.alt = user.username;
                            userPic.className = 'search-result-pic';
                            
                            const userInfo = document.createElement('div');
                            userInfo.className = 'search-result-info';
                            
                            const username = document.createElement('span');
                            username.className = 'search-username';
                            username.textContent = user.username;
                            
                            const fullname = document.createElement('span');
                            fullname.className = 'search-fullname';
                            fullname.textContent = user.fname || '';
                            
                            userInfo.appendChild(username);
                            if (user.fname) userInfo.appendChild(fullname);
                            
                            resultItem.appendChild(userPic);
                            resultItem.appendChild(userInfo);
                            searchResults.appendChild(resultItem);
                        });
                    }
                    
                    searchResults.style.display = 'block';
                })
                .catch(error => {
                    console.error('Erro na pesquisa:', error);
                    searchResults.innerHTML = `<div class="search-result-item error">Erro na pesquisa: ${error.message}</div>`;
                    searchResults.style.display = 'block';
                });
        }, 300); // 300ms de debounce
    }
    
    // Event listeners
    searchBar.addEventListener('input', function() {
        searchUsers(this.value.trim());
    });
    
    document.addEventListener('click', function(e) {
        if (!searchBar.contains(e.target) && !searchResults.contains(e.target)) {
            searchResults.style.display = 'none';
        }
    });
    
    searchBar.addEventListener('focus', function() {
        if (searchResults.innerHTML !== '') {
            searchResults.style.display = 'block';
        }
    });
});

// Abrir modal de denúncia
document.querySelectorAll('.report-post-btn').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.preventDefault();
        const postId = this.getAttribute('data-post-id');
        document.getElementById('report-post-id').value = postId;
        document.getElementById('report-modal').style.display = 'flex';
        
        // Fechar o menu de opções
        document.querySelectorAll('.report-menu').forEach(menu => {
            menu.style.display = 'none';
        });
    });
});

// Fechar modal de denúncia
document.querySelector('.close-report-modal').addEventListener('click', function() {
    document.getElementById('report-modal').style.display = 'none';
});

// Fechar modal ao clicar fora
document.getElementById('report-modal').addEventListener('click', function(e) {
    if (e.target === this) {
        this.style.display = 'none';
    }
});

// Enviar denúncia
document.getElementById('report-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('report_post', '1');
    
    const submitBtn = this.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.textContent = 'Enviando...';
    
    fetch('home.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.error) {
            alert('Erro: ' + data.message);
            return;
        }
        alert(data.message || 'Denúncia enviada com sucesso!');
        document.getElementById('report-modal').style.display = 'none';
        this.reset();
    })
    .catch(error => {
        console.error('Erro:', error);
        alert('Erro ao enviar denúncia.');
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Enviar Denúncia';
    });


    
});

// Função para seguir/parar de seguir usuários
document.querySelectorAll('.follow-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const userId = this.closest('.suggestion-item').getAttribute('data-user-id');
        const isFollowing = this.classList.contains('following');
        const followBtn = this;
        
        fetch('follow_action.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `user_id=${userId}&action=${isFollowing ? 'unfollow' : 'follow'}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (isFollowing) {
                    followBtn.classList.remove('following');
                    followBtn.textContent = 'Seguir';
                } else {
                    followBtn.classList.add('following');
                    followBtn.textContent = 'Seguindo';
                }
            } else {
                alert(data.message || 'Ocorreu um erro');
            }
        })
        .catch(error => {
            console.error('Erro:', error);
            alert('Erro ao processar a ação');
        });
    });
});

// Toggle dark mode
document.getElementById('dark-mode-toggle').addEventListener('click', function(e) {
    e.preventDefault();
    document.body.classList.toggle('dark-mode');
    
    // Salvar preferência no localStorage
    const isDarkMode = document.body.classList.contains('dark-mode');
    localStorage.setItem('darkMode', isDarkMode);
});

// Verificar preferência salva ao carregar a página
if (localStorage.getItem('darkMode') === 'true') {
    document.body.classList.add('dark-mode');
}

// Função para excluir comentários
function deleteComment(commentId, commentElement) {
    fetch('home.php', {
        method: 'POST',
        body: new URLSearchParams({
            delete_comment: 1,
            comment_id: commentId
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            commentElement.remove();
        } else {
            alert(data.error || 'Erro ao excluir comentário');
        }
    })
    .catch(() => alert('Erro ao excluir comentário'));
}

