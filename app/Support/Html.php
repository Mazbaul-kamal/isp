<?php

namespace App\Support;

/**
 * Small HTML fragments shared by Blade components and DataTable cell renderers.
 */
class Html
{
    /** Status → Bootstrap colour. Unknown statuses are grey. */
    public const STATUS_STYLES = [
        'active' => 'success',
        'verified' => 'success',
        'paid' => 'success',
        'resolved' => 'success',
        'online' => 'success',
        'sent' => 'success',
        'inactive' => 'secondary',
        'closed' => 'secondary',
        'void' => 'secondary',
        'pending' => 'warning',
        'partial' => 'warning',
        'suspended' => 'warning',
        'in_progress' => 'info',
        'assigned' => 'info',
        'on_hold' => 'warning',
        'low' => 'secondary',
        'normal' => 'info',
        'high' => 'warning',
        'urgent' => 'danger',
        'open' => 'info',
        'expired' => 'danger',
        'unpaid' => 'danger',
        'failed' => 'danger',
        'rejected' => 'danger',
        'offline' => 'danger',
        'terminated' => 'dark',
        'in_stock' => 'success',
        'issued' => 'info',
        'installed' => 'primary',
        'faulty' => 'danger',
        'written_off' => 'secondary',
        'low_stock' => 'warning',
    ];

    public static function badge(?string $status, ?string $label = null): string
    {
        $status = (string) $status;
        $tone = self::STATUS_STYLES[$status] ?? 'secondary';
        $label ??= __(ucfirst(str_replace('_', ' ', $status)));

        return '<span class="badge-status badge-status-'.$tone.'"><span class="badge-dot"></span>'.e($label).'</span>';
    }

    public static function avatar(?string $url, string $initials, string $size = 'sm'): string
    {
        if ($url) {
            return '<img src="'.e($url).'" alt="" class="avatar avatar-'.$size.'">';
        }

        return '<span class="avatar avatar-'.$size.' avatar-initials">'.e($initials).'</span>';
    }

    /**
     * Row action dropdown. Each item: ['label', 'url', 'icon', 'method' => 'get|post|patch|delete', 'confirm' => text, 'class'].
     *
     * @param  list<array<string, string>>  $items
     */
    public static function actions(array $items): string
    {
        if ($items === []) {
            return '';
        }

        $html = '<div class="dropdown text-end"><button class="btn btn-icon btn-sm btn-ghost" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="'.e(__('Actions')).'"><i class="bi bi-three-dots-vertical"></i></button><ul class="dropdown-menu dropdown-menu-end">';

        foreach ($items as $item) {
            $icon = isset($item['icon']) ? '<i class="bi bi-'.e($item['icon']).' me-2"></i>' : '';
            $class = 'dropdown-item'.(isset($item['class']) ? ' '.$item['class'] : '');
            $method = strtolower($item['method'] ?? 'get');

            if ($method === 'get') {
                $html .= '<li><a class="'.$class.'" href="'.e($item['url']).'">'.$icon.e($item['label']).'</a></li>';

                continue;
            }

            $html .= '<li><form method="POST" action="'.e($item['url']).'"'.(isset($item['confirm']) ? ' data-confirm="'.e($item['confirm']).'"' : '').'>'
                .'<input type="hidden" name="_token" value="'.e(csrf_token()).'">'
                .($method !== 'post' ? '<input type="hidden" name="_method" value="'.e(strtoupper($method)).'">' : '')
                .'<button type="submit" class="'.$class.'">'.$icon.e($item['label']).'</button></form></li>';
        }

        return $html.'</ul></div>';
    }
}
