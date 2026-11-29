<?php

namespace App\Console\Commands;

use App\Models\Visitor;
use App\Services\VisitorPhotoService;
use Illuminate\Console\Command;

/**
 * One-off: move visitor photos saved under public/uploads/visitors (publicly downloadable)
 * into private storage, and point the visitor records at the new files.
 */
class MoveVisitorPhotos extends Command
{
    protected $signature = 'visitors:move-photos {--dry-run : Only report what would be moved}';

    protected $description = 'Move visitor photos from public/uploads into private storage';

    public function handle(VisitorPhotoService $photos): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $moved = $missing = $failed = 0;

        Visitor::where('image', 'like', 'uploads/visitors/%')->chunkById(100, function ($visitors) use ($photos, $dryRun, &$moved, &$missing, &$failed) {
            foreach ($visitors as $visitor) {
                $source = public_path($visitor->image);

                if (!is_file($source)) {
                    $this->warn("Visitor #{$visitor->id}: file not found ({$visitor->image}), using placeholder");
                    $missing++;
                    if (!$dryRun) {
                        $visitor->forceFill(['image' => 'no-image.png'])->save();
                    }
                    continue;
                }

                if ($dryRun) {
                    $this->line("Would move #{$visitor->id}: {$visitor->image}");
                    $moved++;
                    continue;
                }

                try {
                    $path = $photos->put(file_get_contents($source), $visitor->name);
                    $visitor->forceFill(['image' => $path])->save();
                    @unlink($source); // only after the record points at the new file
                    $moved++;
                } catch (\Throwable $e) {
                    $this->error("Visitor #{$visitor->id}: {$e->getMessage()}");
                    $failed++;
                }
            }
        });

        $this->info(($dryRun ? '[dry run] ' : '') . "Moved: {$moved}, missing files: {$missing}, failed: {$failed}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
