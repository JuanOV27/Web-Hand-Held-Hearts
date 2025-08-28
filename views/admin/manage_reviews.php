<?php
// Renderizar mensajes del sistema
echo renderSystemMessages();

// Asegurarse de que $totalPages esté definido
if (!isset($totalPages)) {
    $totalPages = 1;
}
?>
<section>
    <div class="admin-header">
    <div class="header-content">
        <h1>
            <img src="public/icons/buenos-comentarios.png" alt="Reseñas" class="page-icon">
            📝 Gestión de Reseñas
        </h1>
        <p>Modera las reseñas pendientes de aprobación</p>
    </div>
</div>

<div class="reviews-container">
    <!-- Estadísticas rápidas -->
    <div class="stats-cards">
        <div class="stat-card pending">
            <div class="stat-icon">⏳</div>
            <div class="stat-info">
                <h3><?php echo $totalPending; ?></h3>
                <span>Pendientes</span>
            </div>
        </div>
    </div>

    <!-- Lista de reseñas pendientes -->
    <div class="reviews-list">
        <?php if (empty($reviews)): ?>
            <div class="empty-state">
                <img src="public/icons/buenos-comentarios.png" alt="Sin reseñas" class="empty-icon">
                <h3>No hay reseñas pendientes</h3>
                <p>Todas las reseñas han sido moderadas.</p>
            </div>
        <?php else: ?>
            <?php foreach ($reviews as $review): ?>
                <div class="review-item" data-review-id="<?php echo $review['id']; ?>">
                    <div class="review-header">
                        <div class="user-info">
                            <strong><?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?></strong>
                            <span class="username">@<?php echo htmlspecialchars($review['username']); ?></span>
                        </div>
                        <div class="product-info">
                            <span class="product-name"><?php echo htmlspecialchars($review['product_name']); ?></span>
                        </div>
                    </div>
                    
                    <div class="review-content">
                        <div class="rating">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <span class="star <?php echo $i <= $review['rating'] ? 'filled' : ''; ?>">⭐</span>
                            <?php endfor; ?>
                        </div>
                        <div class="comment">
                            <p><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                        </div>
                        
                        <?php if ($review['image']): ?>
                            <div class="review-media">
                                <img src="<?php echo htmlspecialchars($review['image']); ?>" alt="Review image" class="review-image" onclick="openImageModal(this.src)">
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="review-actions">
                        <button class="btn-approve" onclick="approveReview(<?php echo $review['id']; ?>)">
                            <img src="public/icons/me-gusta.png" alt="Aprobar">
                            ✅ Aprobar
                        </button>
                        <button class="btn-reject" onclick="rejectReview(<?php echo $review['id']; ?>)">
                            <img src="public/icons/cancelar.png" alt="Rechazar">
                            ❌ Rechazar
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Paginación -->
    <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?controller=review&action=managePending&page=<?php echo $i; ?>" 
                   class="page-link <?php echo $i == $currentPage ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>
</section>


<!-- Modal para rechazo -->
<div id="rejectModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Rechazar Reseña</h3>
            <span class="close" onclick="closeRejectModal()">&times;</span>
        </div>
        <div class="modal-body">
            <textarea id="rejectReason" placeholder="Razón del rechazo (requerido)" rows="3"></textarea>
        </div>
        <div class="modal-actions">
            <button onclick="closeRejectModal()" class="btn-cancel">Cancelar</button>
            <button onclick="confirmReject()" class="btn-confirm">Rechazar</button>
        </div>
    </div>
</div>

<style>
.admin-header {
    background: linear-gradient(135deg, #9b4dca 0%, #c8aa39 100%);
    color: white;
    padding: 30px 30px 30px;
    border-radius: 15px;
    margin-bottom: 30px;
}

section {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}
.header-content h1 {
    display: flex;
    align-items: center;
    gap: 15px;
    margin: 0 0 8px 0;
}

.page-icon {
    width: 35px;
    height: 35px;
    filter: brightness(0) invert(1);
}

.stats-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    gap: 15px;
}

.stat-card.pending {
    border-left: 4px solid #ffc107;
}

.stat-icon {
    font-size: 2rem;
}

.stat-info h3 {
    margin: 0;
    font-size: 1.8rem;
    color: #333;
}

.stat-info span {
    color: #666;
    font-size: 0.9rem;
}

.reviews-list {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.review-item {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    border-left: 4px solid #ffc107;
}

.review-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.user-info strong {
    color: #333;
    font-size: 1.1rem;
}

.username {
    color: #666;
    font-size: 0.9rem;
    margin-left: 8px;
}

.product-name {
    background: #f1f5f9;
    padding: 4px 8px;
    border-radius: 6px;
    font-size: 0.9rem;
    color: #9b4dca;
    font-weight: 600;
}

.rating {
    margin-bottom: 10px;
}

.star.filled {
    color: #ffd700;
}

.comment {
    margin-bottom: 15px;
    line-height: 1.6;
}

.review-image {
    max-width: 200px;
    max-height: 150px;
    border-radius: 8px;
    cursor: pointer;
    transition: transform 0.3s ease;
}

.review-image:hover {
    transform: scale(1.05);
}

.review-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
}

.btn-approve,
.btn-reject {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 8px 16px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-approve {
    background: rgba(72, 187, 120, 0.1);
    color: #2f855a;
    border: 1px solid rgba(72, 187, 120, 0.3);
}

.btn-reject {
    background: rgba(245, 101, 101, 0.1);
    color: #c53030;
    border: 1px solid rgba(245, 101, 101, 0.3);
}

.btn-approve:hover {
    background: rgba(72, 187, 120, 0.2);
    transform: translateY(-2px);
}

.btn-reject:hover {
    background: rgba(245, 101, 101, 0.2);
    transform: translateY(-2px);
}

.btn-approve img,
.btn-reject img {
    width: 16px;
    height: 16px;
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
    background: white;
    border-radius: 12px;
}

.empty-icon {
    width: 60px;
    height: 60px;
    opacity: 0.5;
    margin-bottom: 20px;
}

.pagination {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin-top: 30px;
}

.page-link {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    text-decoration: none;
    color: #666;
    transition: all 0.3s ease;
}

.page-link.active,
.page-link:hover {
    background: #9b4dca;
    color: white;
    border-color: #9b4dca;
}

.modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}

.modal-content {
    background: white;
    border-radius: 12px;
    max-width: 500px;
    width: 90%;
    overflow: hidden;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    background: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

.modal-body {
    padding: 20px;
}

.modal-body textarea {
    width: 100%;
    border: 1px solid #ddd;
    border-radius: 6px;
    padding: 10px;
    resize: vertical;
}

.modal-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    padding: 20px;
    background: #f8f9fa;
}

.btn-cancel,
.btn-confirm {
    padding: 8px 16px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 600;
}

.btn-cancel {
    background: #f1f5f9;
    color: #666;
}

.btn-confirm {
    background: #dc3545;
    color: white;
}

.close {
    font-size: 1.5rem;
    cursor: pointer;
    color: #666;
}
</style>

<script>
let currentReviewId = null;

function approveReview(reviewId) {
    if (!confirm('¿Aprobar esta reseña?')) return;
    
    fetch('index.php?controller=admin&action=approveReview', {  // ← CAMBIADO A ADMIN
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `review_id=${reviewId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.querySelector(`[data-review-id="${reviewId}"]`).remove();
            showNotification(data.message, 'success');
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        showNotification('Error de conexión', 'error');
    });
}

function rejectReview(reviewId) {
    currentReviewId = reviewId;
    document.getElementById('rejectModal').style.display = 'flex';
    document.getElementById('rejectReason').focus();
}

function closeRejectModal() {
    document.getElementById('rejectModal').style.display = 'none';
    document.getElementById('rejectReason').value = '';
    currentReviewId = null;
}

function confirmReject() {
    const reason = document.getElementById('rejectReason').value.trim();
    if (!reason) {
        showNotification('Debes proporcionar una razón', 'error');
        return;
    }
    
    fetch('index.php?controller=admin&action=rejectReview', {  // ← CAMBIADO A ADMIN
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `review_id=${currentReviewId}&reason=${encodeURIComponent(reason)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.querySelector(`[data-review-id="${currentReviewId}"]`).remove();
            closeRejectModal();
            showNotification(data.message, 'success');
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        showNotification('Error de conexión', 'error');
    });
}

function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${type === 'success' ? '#48bb78' : '#f56565'};
        color: white;
        padding: 1rem 1.5rem;
        border-radius: 8px;
        z-index: 1000;
        animation: slideInRight 0.3s ease;
    `;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOutRight 0.3s ease';
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 300);
    }, 4000);
}

// CSS para animaciones
const style = document.createElement('style');
style.textContent = `
    @keyframes slideInRight {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    @keyframes slideOutRight {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
`;
document.head.appendChild(style);
</script>