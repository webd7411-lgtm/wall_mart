<?php

namespace App\Http\Controllers;

use App\Services\SoftwareUpdaterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SoftwareUpdateController extends Controller
{
    public function __construct(private SoftwareUpdaterService $updater)
    {
    }

    public function index()
    {
        $currentVersion = $this->updater->getCurrentVersion();
        $feedUrl = $this->updater->getFeedUrl();
        $backupDir = $this->updater->getBackupDir();
        $status = $this->updater->getStatus();
        $isRunning = $this->updater->isRunning();

        $canEdit = !auth()->check()
            || auth()->user()->hasRole('Super Admin')
            || auth()->user()->can('settings.edit')
            || auth()->user()->can('settings.update');

        return view('admin_panel.software_update.index', compact(
            'currentVersion',
            'feedUrl',
            'backupDir',
            'status',
            'isRunning',
            'canEdit'
        ));
    }

    public function saveFeedUrl(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'feed_url' => ['required', 'url', 'regex:/^https?:\/\//i'],
        ]);

        try {
            $this->updater->saveFeedUrl($validated['feed_url']);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Update feed URL saved.',
            'feed_url' => $this->updater->getFeedUrl(),
        ]);
    }

    public function check(Request $request): JsonResponse
    {
        $feedUrl = $request->input('feed_url');
        $result = $this->updater->checkForUpdates(
            is_string($feedUrl) && trim($feedUrl) !== '' ? trim($feedUrl) : null
        );

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function install(): JsonResponse
    {
        if ($this->updater->isRunning()) {
            return response()->json([
                'ok' => false,
                'message' => 'An update is already in progress.',
            ], 409);
        }

        $check = $this->updater->checkForUpdates();
        if (empty($check['ok'])) {
            return response()->json([
                'ok' => false,
                'message' => $check['error'] ?? 'Could not verify update manifest.',
            ], 422);
        }

        if (empty($check['update_available'])) {
            return response()->json([
                'ok' => false,
                'message' => 'Application is already up to date (v'.$check['current_version'].').',
            ], 422);
        }

        if (!empty($check['full_installer_required'])) {
            return response()->json([
                'ok' => false,
                'message' => 'This release requires running the full desktop installer.',
            ], 422);
        }

        try {
            $started = $this->updater->startUpdate($check);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 500);
        }

        return response()->json($started, 202);
    }

    public function status(): JsonResponse
    {
        $status = $this->updater->getStatus();
        $status['running'] = $this->updater->isRunning();

        return response()->json($status);
    }
}
