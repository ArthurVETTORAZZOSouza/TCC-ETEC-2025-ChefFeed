document.getElementById('theme-toggle').addEventListener('click', () => {
    document.documentElement.classList.toggle('light-theme');
    document.body.classList.toggle('light-theme');
    document.querySelector('.admin-header').classList.toggle('light-theme');
    document.querySelector('.admin-sidebar').classList.toggle('light-theme');
    document.querySelector('.admin-main').classList.toggle('light-theme');
    document.querySelectorAll('.section').forEach(s => s.classList.toggle('light-theme'));
    document.querySelectorAll('.data-table').forEach(t => t.classList.toggle('light-theme'));
    document.querySelectorAll('.menu-link').forEach(l => l.classList.toggle('light-theme'));
    document.querySelectorAll('.btn-primary').forEach(b => b.classList.toggle('light-theme'));
    document.querySelectorAll('.btn-secondary').forEach(b => b.classList.toggle('light-theme'));
    document.querySelectorAll('.stat-card').forEach(s => s.classList.toggle('light-theme'));
    document.querySelectorAll('.stat-value').forEach(s => s.classList.toggle('light-theme'));
    document.querySelectorAll('.data-table th').forEach(th => th.classList.toggle('light-theme'));
});

function filterTable(input, tableId) {
    const filter = input.value.toLowerCase();
    const table = document.getElementById(tableId);
    const rows = table.querySelectorAll("tbody tr");

    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(filter) ? '' : 'none';
    });
}

// Script para navegação entre seções
document.querySelectorAll('.menu-link').forEach(link => {
    link.addEventListener('click', function(e) {
        e.preventDefault();
        const targetSection = this.getAttribute('data-target');

        document.querySelectorAll('.section').forEach(section => {
            section.style.display = 'none';
        });

        document.getElementById(targetSection).style.display = 'block';

        document.querySelectorAll('.menu-link').forEach(ml => {
            ml.classList.remove('active');
        });
        this.classList.add('active');
    });
});

// Exibir apenas a seção do dashboard por padrão
document.querySelectorAll('.section').forEach(section => {
    section.style.display = 'none';
});
document.getElementById('dashboard-section').style.display = 'block';

function toggleComments(postId) {
    var div = document.getElementById('comments-' + postId);
    div.style.display = div.style.display === 'none' ? 'block' : 'none';
}
