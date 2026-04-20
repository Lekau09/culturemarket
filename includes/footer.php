    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <a href="<?= BASE_URL ?>/" class="footer-logo">
                        <span class="brand-icon"><?= getSvgIcon('mountain', 24) ?></span>
                        <span class="brand-text">Culture<span class="brand-accent">Market</span> <sup>LS</sup></span>
                    </a>
                    <p class="footer-desc">The premier digital marketplace for authentic Basotho streetwear brands and heritage textile producers. Supporting local creatives, preserving culture.</p>
                    <div class="footer-socials">
                        <a href="#" class="social-link" aria-label="Instagram">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>
                        </a>
                        <a href="#" class="social-link" aria-label="Facebook">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
                        </a>
                        <a href="#" class="social-link" aria-label="TikTok">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-2.88 2.5 2.89 2.89 0 0 1 0-5.78 2.92 2.92 0 0 1 .88.13V9.4a6.84 6.84 0 0 0-1-.05A6.33 6.33 0 0 0 3 15.57 6.33 6.33 0 0 0 9.37 22a6.33 6.33 0 0 0 6.33-6.33V9.14a8.16 8.16 0 0 0 3.89.98V6.69z"/></svg>
                        </a>
                        <a href="#" class="social-link" aria-label="Twitter/X">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4l11.733 16h4.267l-11.733 -16z"/><path d="M4 20l6.768 -6.768m2.46 -2.46l6.772 -6.772"/></svg>
                        </a>
                    </div>
                </div>

                <div class="footer-links">
                    <h4 class="footer-heading">Shop</h4>
                    <ul>
                        <li><a href="<?= BASE_URL ?>/products/?category=streetwear">Streetwear</a></li>
                        <li><a href="<?= BASE_URL ?>/products/?category=heritage-textiles">Heritage Textiles</a></li>
                        <li><a href="<?= BASE_URL ?>/products/?category=accessories">Accessories</a></li>
                        <li><a href="<?= BASE_URL ?>/products/?category=limited-editions">Limited Editions</a></li>
                    </ul>
                </div>

                <div class="footer-links">
                    <h4 class="footer-heading">Account</h4>
                    <ul>
                        <li><a href="<?= BASE_URL ?>/auth/login.php">Login</a></li>
                        <li><a href="<?= BASE_URL ?>/auth/register.php">Register</a></li>
                        <li><a href="<?= BASE_URL ?>/cart/">Cart</a></li>
                        <li><a href="<?= BASE_URL ?>/orders/">Order History</a></li>
                    </ul>
                </div>

                <div class="footer-newsletter">
                    <h4 class="footer-heading">Stay in the Loop</h4>
                    <p>Get exclusive drops, cultural stories, and early access to new collections.</p>
                    <form class="newsletter-form" id="newsletterForm">
                        <span data-check-icon style="display:none;"><?= getSvgIcon('check', 18) ?></span>
                        <input type="email" placeholder="Your email address" required>
                        <button type="submit" class="btn btn-accent">Subscribe</button>
                    </form>
                </div>
            </div>

            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> CultureMarket LS. All rights reserved. Built with ♥ in Lesotho.</p>
                <div class="footer-payments">
                    <span class="payment-badge">M-Pesa</span>
                    <span class="payment-badge">EcoCash</span>
                    <span class="payment-badge">COD</span>
                </div>
            </div>
        </div>
    </footer>

    <!-- Core JS -->
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script src="<?= ASSETS_URL ?>/js/main.js"></script>
    <?php if (isset($extraJs)): ?>
        <?php foreach ($extraJs as $js): ?>
            <script src="<?= ASSETS_URL ?>/js/<?= $js ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
