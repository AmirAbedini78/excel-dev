<?php
/**
 * ErpSmart AiBridge → excel-dev SoR (read-only).
 * No proposal approve/execute. No GL/stock/cash mutation.
 */
require __DIR__ . '/app/bootstrap.php';
AiBridgeFacade::handle();
