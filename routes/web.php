<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\IpGenerationController;

Route::get('/', function () {
    return view('welcome');
});

// IP Generation Routes
Route::prefix('api/ip-generation')->group(function () {
    // Generate IPs for a specific range
    Route::post('/ranges/{rangeId}/generate', [IpGenerationController::class, 'generateForRange'])
        ->name('ip-generation.range.generate');

    // Generate IPs for all active ranges
    Route::post('/ranges/generate-all', [IpGenerationController::class, 'generateForAllRanges'])
        ->name('ip-generation.ranges.generate-all');

    // Get all IP ranges with statistics
    Route::get('/ranges', [IpGenerationController::class, 'getRanges'])
        ->name('ip-generation.ranges.index');

    // Get available IPs from a range
    Route::get('/ranges/{rangeId}/available-ips', [IpGenerationController::class, 'getAvailableIps'])
        ->name('ip-generation.range.available-ips');

    // Get all IPs from a range
    Route::get('/ranges/{rangeId}/ips', [IpGenerationController::class, 'getAllIps'])
        ->name('ip-generation.range.ips');

    // Get IP statistics for a range
    Route::get('/ranges/{rangeId}/statistics', [IpGenerationController::class, 'getStatistics'])
        ->name('ip-generation.range.statistics');

    // Assign IP to VM
    Route::post('/assign', [IpGenerationController::class, 'assignIp'])
        ->name('ip-generation.assign');

    // Release IP from VM
    Route::post('/release', [IpGenerationController::class, 'releaseIp'])
        ->name('ip-generation.release');

    // Sync IPs with VM data
    Route::post('/sync-vm-data', [IpGenerationController::class, 'syncWithVmData'])
        ->name('ip-generation.sync-vm-data');

    // Check specific IP usage
    Route::post('/check-ip-usage', [IpGenerationController::class, 'checkIpUsage'])
        ->name('ip-generation.check-ip-usage');

    // Update specific IP with VM data
    Route::post('/update-ip-vm-data', [IpGenerationController::class, 'updateIpWithVmData'])
        ->name('ip-generation.update-ip-vm-data');

    // Get all used IPs from VM data
    Route::get('/used-ips', [IpGenerationController::class, 'getAllUsedIps'])
        ->name('ip-generation.used-ips');

    // Get IP comparison between database and VM data
    Route::get('/comparison', [IpGenerationController::class, 'getIpComparison'])
        ->name('ip-generation.comparison');

    // Get VM flagging statistics
    Route::get('/flagging-statistics', [IpGenerationController::class, 'getVmFlaggingStatistics'])
        ->name('ip-generation.flagging-statistics');

    // Get IPs with flagging information
    Route::get('/ips-with-flagging', [IpGenerationController::class, 'getIpsWithFlagging'])
        ->name('ip-generation.ips-with-flagging');

    // Duplicate IP management
    Route::get('/duplicate-ips', [IpGenerationController::class, 'checkDuplicateIps'])
        ->name('ip-generation.duplicate-ips');

    Route::post('/remove-duplicate-ips', [IpGenerationController::class, 'removeDuplicateIps'])
        ->name('ip-generation.remove-duplicate-ips');

    Route::post('/validate-ip-range', [IpGenerationController::class, 'validateIpRange'])
        ->name('ip-generation.validate-ip-range');
});
