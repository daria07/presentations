/*
   Маркеры пунктов: значки, номера или точки (поле slide.marker).
   Вёрстка (deck/slides/bullets.blade.php) ставит значок, если он есть
   у пункта, иначе — точку при marker = 'dot', иначе номер. Поэтому
   «номера» и «точки» убирают значки, а прежние прячут в icon_was —
   чтобы при возврате к значкам вернулись те, что подбирал ИИ.
   Имена значков — из App\Services\Deck\Icons.
*/
export type Marker = 'icon' | 'number' | 'dot' | 'none';

type Bullet = {
    title: string;
    text: string;
    icon?: string | null;
    icon_was?: string | null;
};

const NEUTRAL = [
    'check',
    'star',
    'idea',
    'target',
    'layers',
    'bolt',
    'arrow',
    'link',
    'gear',
    'globe',
];

function freeIcon(used: string[]): string {
    return NEUTRAL.find((name) => !used.includes(name)) ?? NEUTRAL[0];
}

/* Какие маркеры сейчас на слайде */
export function markerOf(slide: {
    marker?: string | null;
    bullets?: Bullet[];
}): Marker {
    const bullets = slide.bullets ?? [];

    if (
        slide.marker === 'icon' ||
        (bullets.length && bullets.every((b) => b.icon))
    ) {
        return 'icon';
    }

    if (slide.marker === 'none') return 'none';

    return slide.marker === 'dot' ? 'dot' : 'number';
}

/*
   Значок для нового пункта. Среди значков пункт без значка показал бы
   номер («4» среди картинок) — даём ему значок, которого на слайде ещё
   нет. При номерах и точках — без значка.
*/
export function iconForNewBullet(
    bullets: Bullet[],
    marker: string | null = null,
): string | null {
    if (markerOf({ marker, bullets }) !== 'icon') return null;

    return freeIcon(bullets.map((b) => b.icon).filter(Boolean) as string[]);
}

/* Сменить маркеры пунктов слайда */
export function applyMarker(
    slide: { marker?: string | null; bullets?: Bullet[] },
    kind: Marker,
): void {
    const bullets = slide.bullets ?? [];

    slide.marker = kind;

    if (kind === 'icon') {
        const used: string[] = [];

        for (const b of bullets) {
            b.icon = b.icon || b.icon_was || freeIcon(used);
            b.icon_was = null;
            used.push(b.icon);
        }

        return;
    }

    for (const b of bullets) {
        if (b.icon) b.icon_was = b.icon;
        b.icon = null;
    }
}
