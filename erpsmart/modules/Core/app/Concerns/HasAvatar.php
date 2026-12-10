<?php
/**
 * Concord CRM - https://www.concordcrm.com
 *
 * @version   1.7.0
 *
 * @link      Releases - https://www.concordcrm.com/releases
 * @link      Terms Of Service - https://www.concordcrm.com/terms
 *
 * @copyright Copyright (c) 2022-2025 KONKORD DIGITAL
 */

namespace Modules\Core\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;

/** @mixin \Modules\Core\Models\Model */
trait HasAvatar
{
    /**
     * Get avatar URL for an email.
     *
     * Uses a local deterministic SVG (no gravatar.com) so VPN/offline installs
     * do not block the SPA shell on an external avatar request.
     */
    public function getGravatarUrl(?string $email = null, string|int $size = '40'): string
    {
        $email ??= $this->email ?? '';
        $hash = md5(strtolower(trim($email)));
        $initial = strtoupper(substr(trim($email) !== '' ? trim($email) : 'U', 0, 1));
        $hue = hexdec(substr($hash, 0, 2)) % 360;
        $size = max(16, (int) $size);

        $svg = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%1$d" height="%1$d" viewBox="0 0 %1$d %1$d">'
            .'<rect width="100%%" height="100%%" fill="hsl(%2$d,45%%,40%%)"/>'
            .'<text x="50%%" y="54%%" text-anchor="middle" dominant-baseline="middle" '
            .'fill="#fff" font-family="system-ui,sans-serif" font-size="%3$d">%4$s</text></svg>',
            $size,
            $hue,
            (int) round($size * 0.45),
            htmlspecialchars($initial, ENT_QUOTES, 'UTF-8')
        );

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /**
     * Get the model avatar URL.
     */
    protected function avatarUrl(): Attribute
    {
        return Attribute::get(function () {
            if (is_null($this->avatar)) {
                return $this->getGravatarUrl();
            }

            return $this->uploadedAvatarUrl;
        });
    }

    /**
     * Get the actual uploaded path URL for src image.
     */
    protected function uploadedAvatarUrl(): Attribute
    {
        return Attribute::get(function () {
            if (is_null($this->avatar)) {
                return null;
            }

            return Storage::url($this->avatar);
        });
    }
}
