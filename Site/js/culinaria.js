const btn = document.querySelector("#btn");
const sidebar = document.querySelector(".sidebar");
const homeContent = document.querySelector(".home_content");

btn.addEventListener("click", () => {
    sidebar.classList.toggle("active");
    homeContent.style.marginLeft = sidebar.classList.contains("active") ? "240px" : "78px";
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

// Limpar busca
document.addEventListener('DOMContentLoaded', function () {
    const clearBtn = document.getElementById('clearSearch');
    const searchInput = document.getElementById('searchInput');
    const searchForm = document.getElementById('searchForm');
    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            searchInput.value = '';
            searchForm.submit();
        });
    }
});

// Abrir modal ao clicar em "Ver Receita"
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.view-recipe-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const postId = this.getAttribute('data-post-id');
            // Busca os dados do card correspondente
            const card = this.closest('.recipe-card');
            if (!card) return;

            // Preenche o modal com os dados do card
            document.getElementById('modalRecipeImage').src = card.querySelector('.recipe-image').src;
            document.getElementById('modalRecipeTitle').textContent = card.querySelector('.recipe-title').textContent;
            document.getElementById('modalRecipeAvatar').src = card.querySelector('.author-avatar').src;
            document.getElementById('modalRecipeUsername').textContent = card.querySelector('.author-name').textContent;
            document.getElementById('modalRecipeDescription').textContent = card.querySelector('.recipe-description').textContent;
            // Se quiser preencher categoria, dificuldade, etc, adicione elementos no HTML e preencha aqui

            // Exibe o modal
            document.getElementById('recipeModal').style.display = 'block';
        });
    });

    // Fechar modal ao clicar no botão de fechar
    document.querySelectorAll('.close-modal').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('recipeModal').style.display = 'none';
        });
    });

    // Fechar modal ao clicar fora do conteúdo
    document.getElementById('recipeModal').addEventListener('click', function (e) {
        if (e.target === this) {
            this.style.display = 'none';
        }
    });
});

document.addEventListener('DOMContentLoaded', function() {
    // Toggle dark mode
    const darkModeToggle = document.getElementById('dark-mode-toggle');
    if (darkModeToggle) {
        darkModeToggle.addEventListener('click', function(e) {
            e.preventDefault();
            document.body.classList.toggle('dark-mode');
            
            // Salvar preferência no localStorage
            const isDarkMode = document.body.classList.contains('dark-mode');
            localStorage.setItem('darkMode', isDarkMode);
        });
    }

    // Verificar preferência salva ao carregar a página
    if (localStorage.getItem('darkMode') === 'true') {
        document.body.classList.add('dark-mode');
    }

    // Restante do seu código existente...
});