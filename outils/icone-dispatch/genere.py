"""Icône de l'application dispatcher : l'oiseau EMAE doré sur fond blanc.

Pourquoi : le dispatcher et le technicien avaient la même icône (fond bleu marine) ;
celle-ci, blanche et dorée, évite de se tromper d'application sur le téléphone ou l'ordinateur.

Usage (depuis la racine du site) : python3 outils/icone-dispatch/genere.py
Produit dans assets/img/ : dispatch-icon-192.png, dispatch-icon-512.png,
dispatch-icon-maskable-512.png, dispatch-apple-touch-icon.png, dispatch-favicon-32.png.
"""
import os
import numpy as np
from PIL import Image

RACINE = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
IMG = os.path.join(RACINE, 'assets', 'img')

# L'oiseau seul : les 255 premières colonnes du logo clair (le texte « EMAE » commence après).
logo = np.array(Image.open(os.path.join(IMG, 'logo-emae-clair.png')).convert('RGBA'))[:, :255].astype(float)
ys, xs = np.where(logo[:, :, 3] > 8)
logo = logo[ys.min():ys.max() + 1, xs.min():xs.max() + 1]
r, g, b, al = logo[..., 0], logo[..., 1], logo[..., 2], logo[..., 3]
BLEU = b > r + 30                      # trait bleu du logo
ORANGE = (r > b + 60) & ~BLEU          # trait orange
NEUTRE = ~BLEU & ~ORANGE               # traits blancs


def hexa(c):
    return np.array([int(c[i:i + 2], 16) for i in (1, 3, 5)], float)


def degrade(h, w, c1, c2):
    t = (np.add.outer(np.arange(h) / h, np.arange(w) / w) / 2)[..., None]
    return hexa(c1) * (1 - t) + hexa(c2) * t


def oiseau_dore():
    h, w = al.shape
    out = np.zeros((h, w, 4))
    for masque, couleur in ((ORANGE, ('#e8bf5e', '#b3842a')), (BLEU, ('#d2aa55', '#9a722a')), (NEUTRE, ('#4a360f', '#2e2108'))):
        out[masque, :3] = degrade(h, w, *couleur)[masque]
        out[masque, 3] = al[masque]
    return Image.fromarray(out.clip(0, 255).astype('uint8'), 'RGBA')


def icone(taille, part):
    """part : largeur de l'oiseau par rapport à l'icône (plus petit pour la version « maskable », rognée en cercle)."""
    fond = Image.fromarray(degrade(1024, 1024, '#ffffff', '#f1f1f3').astype('uint8')).convert('RGBA')
    o = oiseau_dore()
    w = int(1024 * part)
    h = int(o.height * w / o.width)
    fond.alpha_composite(o.resize((w, h), Image.LANCZOS), ((1024 - w) // 2, (1024 - h) // 2 - 10))
    return fond.convert('RGB').resize((taille, taille), Image.LANCZOS)


icone(512, .68).save(os.path.join(IMG, 'dispatch-icon-512.png'), optimize=True)
icone(192, .68).save(os.path.join(IMG, 'dispatch-icon-192.png'), optimize=True)
icone(512, .56).save(os.path.join(IMG, 'dispatch-icon-maskable-512.png'), optimize=True)
icone(180, .68).save(os.path.join(IMG, 'dispatch-apple-touch-icon.png'), optimize=True)
icone(32, .90).save(os.path.join(IMG, 'dispatch-favicon-32.png'), optimize=True)
print('Icônes du dispatcher générées dans assets/img/.')
