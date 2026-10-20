<?php

namespace App\Services;

/**
 * MonthlyWorkSummaryService
 *
 * Centralized service for computing employee and workforce monthly work summaries,
 * attendance metrics, and strict separation between regular office work, overtime (5pm-7pm),
 * night work days (office work after 7pm, days only), and remote work.
 */
class MonthlyWorkSummaryService extends WorkTimeClassificationService {}
