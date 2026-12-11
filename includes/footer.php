<?php
/**
 * HTML Footer & Script Loader
 * Russel's Glass, Wood and Metals
 */
require_once __DIR__ . '/../config/config.php';
?>
        </main>

        <!-- System Footer -->
        <footer class="bg-white border-top py-3 px-4 text-center text-muted small mt-auto no-print">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
                <div>
                    <strong><?= APP_NAME ?></strong> &bull; <?= SHOP_ADDRESS ?>
                </div>
                <div>
                    <span>Capstone Management System &bull; <?= date('Y') ?></span>
                </div>
            </div>
        </footer>
    </div><!-- /#content-wrapper -->
</div><!-- /#wrapper -->

<!-- Scripts: jQuery, Bootstrap 5 Bundle, DataTables, Chart.js (Local Offline) -->
<script src="<?= BASE_URL ?>/assets/vendor/js/jquery.min.js"></script>
<script src="<?= BASE_URL ?>/assets/vendor/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/vendor/js/jquery.dataTables.min.js"></script>
<script src="<?= BASE_URL ?>/assets/vendor/js/dataTables.bootstrap5.min.js"></script>
<script src="<?= BASE_URL ?>/assets/vendor/js/dataTables.responsive.min.js"></script>
<script src="<?= BASE_URL ?>/assets/vendor/js/responsive.bootstrap5.min.js"></script>
<script src="<?= BASE_URL ?>/assets/vendor/js/chart.umd.min.js"></script>

<!-- Application Scripts -->
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
