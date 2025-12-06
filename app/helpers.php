<?php
namespace App;

function e(?string $value): string {
	return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void {
	header('Location: ' . BASE_URL . ltrim($path, '/'));
	exit;
}

function calculateBusinessDays(string $startDate, string $endDate): int {
	$start = new \DateTime($startDate);
	$end = new \DateTime($endDate);
	if ($end < $start) {
		return 0;
	}
	$days = 0;
	while ($start <= $end) {
		$dayOfWeek = (int)$start->format('N');
		if ($dayOfWeek <= 5) {
			$days++;
		}
		$start->modify('+1 day');
	}
	return $days;
}

function formatDate(string $date): string {
	return (new \DateTime($date))->format('d/m/Y');
} 