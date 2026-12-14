<?php
// includes/zovio-ai-widget.php - Reusable ZOVIO AI Floating Chatbot Widget
?>
<link rel="stylesheet" href="assets/css/zovio-ai.css" />

<!-- Floating ZOVIO AI Launcher Button -->
<button type="button" id="zovioAiFab" class="zovio-ai-fab" aria-label="Open ZOVIO AI Assistant">
  <span class="zovio-ai-fab-icon"><i class="bi bi-stars"></i></span>
  <span>ZOVIO AI</span>
</button>

<!-- ZOVIO AI Chat Window -->
<div id="zovioAiWindow" class="zovio-ai-window" role="dialog" aria-label="ZOVIO AI Food Assistant">
  <div class="zovio-ai-header">
    <div class="d-flex align-items-center gap-2">
      <div class="zovio-ai-avatar">
        <i class="bi bi-robot"></i>
        <span class="zovio-ai-online-dot"></span>
      </div>
      <div style="line-height: 1.2;">
        <h6 class="fw-bold mb-0 text-white" style="font-size: 0.96rem;">ZOVIO AI</h6>
        <small class="text-white-50" style="font-size: 0.7rem;">Your Mood. Your Budget. Your Meal.</small>
      </div>
    </div>
    <div class="d-flex align-items-center gap-1">
      <button type="button" id="zovioAiResetBtn" class="btn btn-sm text-white-50 p-1" title="Restart Conversation">
        <i class="bi bi-arrow-clockwise fs-6"></i>
      </button>
      <button type="button" id="zovioAiCloseBtn" class="btn btn-sm text-white p-1" title="Close">
        <i class="bi bi-x-lg"></i>
      </button>
    </div>
  </div>

  <!-- Conversation Stream -->
  <div id="zovioAiMessages" class="zovio-ai-messages"></div>

  <!-- Input Area -->
  <div class="zovio-ai-footer">
    <form id="zovioAiForm" class="zovio-ai-input-wrap" autocomplete="off">
      <input type="text" id="zovioAiInput" placeholder="Type mood, budget (e.g. Rs. 1000 combo), or craving..." />
      <button type="submit" class="zovio-ai-send-btn" aria-label="Send message">
        <i class="bi bi-send-fill" style="font-size: 0.85rem;"></i>
      </button>
    </form>
  </div>
</div>

<!-- Fallback Dish Detail Modal for AI View Details -->
<div class="modal fade" id="aiDishDetailModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
      <div class="position-relative">
        <img id="aiDetailImg" src="" alt="Dish" style="width: 100%; height: 185px; object-fit: cover;">
        <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-2 bg-dark bg-opacity-50 p-2 rounded-circle" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="d-flex justify-content-between align-items-center mb-1">
          <span class="badge bg-danger bg-opacity-10 text-danger small" id="aiDetailCat">Category</span>
          <span class="badge bg-success bg-opacity-10 text-success small">Available</span>
        </div>
        <h5 class="fw-bold text-dark mb-1" id="aiDetailName">Dish Name</h5>
        <h5 class="fw-bold text-danger mb-2" id="aiDetailPrice">Rs. 0</h5>
        <p class="small text-muted mb-2" id="aiDetailDesc"></p>
        <div class="p-2 rounded-3 bg-light border small mb-3">
          <i class="bi bi-lightbulb-fill text-warning me-1"></i>
          <span id="aiDetailReason"></span>
        </div>
        <button type="button" id="aiDetailAddBtn" class="btn btn-danger w-100 rounded-pill fw-bold py-2">
          <i class="bi bi-cart-plus-fill me-1"></i> Add to Cart
        </button>
      </div>
    </div>
  </div>
</div>

<script src="assets/js/zovio-ai.js"></script>
