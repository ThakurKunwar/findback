# Design system

## Palette (exact)
| Role | Hex | Token |
|---|---|---|
| Page background | `#F4EFE7` | `paper` |
| Cards | `#FAF7F1` | `card` |
| Main text | `#171916` | `ink` |
| Primary buttons | `#18231B` (text `#F4EFE7`) | `forest` |
| Secondary buttons | transparent, `forest/30` border | `secondary` variant |
| Borders | `#DED6C9` | `line` |
| Highlights | `#A8B77C` | `sage` |

Support tints (kept minimal): `sage-soft`, `clay` (the "Lost" accent), `amber-soft` (warnings), `danger-soft`.

## Type
One family: Inter (self-hosted). Weight and size carry hierarchy; no decorative fonts.

## Writing rules
1. Lead with the keyword or verb. "Claim this item", not "Click here if you would like to claim".
2. One idea per sentence, one line where possible. Readers scan; headings must carry the point.
3. Highlight at most one phrase per page with `.hl` (the sage marker).
4. Explain only what a person needs at that moment. Everything else is hidden until asked (for example "Add brand or colour").
5. Group secondary actions into one menu ("Manage", "Share") instead of a row of buttons.
6. Warnings say what is wrong and what to do.

## Files
- `components/layout/header|footer|bottom-nav.blade.php`: the page frame, each in its own file.
- `components/layouts/app|auth|admin|bare.blade.php`: page shells.
- `components/ui/*`: buttons, inputs, cards, badges, dropdown, toast.
