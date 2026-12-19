<?php
namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider {
  public function register(): void {}
  public function boot(): void {
    // @t('classes') -> "Classes" / "Courses" / "Batches";  @tl(...) -> lowercase
    Blade::directive('t', fn($e) => "<?php echo e(\\App\\Support\\Lbl::t($e)); ?>");
    Blade::directive('tl', fn($e) => "<?php echo e(mb_strtolower(\\App\\Support\\Lbl::t($e))); ?>");
  }
}
