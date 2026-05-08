document.addEventListener('DOMContentLoaded', function () {
    const filterButtons = document.querySelectorAll('.filter-btn');
    const armadaItems = document.querySelectorAll('.armada-item');
    const emptyState = document.getElementById('emptyState');

    filterButtons.forEach(button => {
        button.addEventListener('click', function () {
            const filter = this.getAttribute('data-filter');
            let visibleCount = 0;

            filterButtons.forEach(btn => btn.classList.remove('active'));
            this.classList.add('active');

            armadaItems.forEach(item => {
                const categories = item.getAttribute('data-category') || '';

                if (filter === 'all' || categories.includes(filter)) {
                    item.classList.remove('d-none');
                    visibleCount++;
                } else {
                    item.classList.add('d-none');
                }
            });

            if (visibleCount === 0) {
                emptyState.classList.remove('d-none');
            } else {
                emptyState.classList.add('d-none');
            }
        });
    });

    const detailButtons = document.querySelectorAll('.btn-detail');
    const detailModalTitle = document.getElementById('detailModalTitle');
    const detailModalBody = document.getElementById('detailModalBody');

    detailButtons.forEach(button => {
        button.addEventListener('click', function () {
            if (!detailModalTitle || !detailModalBody) return;
            detailModalTitle.textContent = this.dataset.title || 'Detail Armada';
            detailModalBody.textContent = this.dataset.description || 'Deskripsi tidak tersedia.';
        });
    });
});