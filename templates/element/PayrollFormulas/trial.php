<div class="my-2" data-inspection role="status" aria-live="polite"></div>
<?php if ($canTest) : ?>
    <section data-inputs hidden>
        <div class="row g-2" data-values></div>
        <button type="button" class="crud-btn crud-btn-primary my-2" data-execute>Tính thử</button>
    </section>
    <div data-results role="status" aria-live="polite"></div>
<?php endif; ?>
