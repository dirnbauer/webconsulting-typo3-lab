"""Refresh the Gütezeichen article images and its narrated Lab film."""
import argparse

from project_films import FILM, RESOURCES, build as build_film


def screenshots(hero):
    """Use the same public captures for the article and the film."""
    from PIL import Image

    hero.mkdir(parents=True, exist_ok=True)
    for name, shot, rect in [
        ('kosten', 'kosten', (0, 0, 2840, 1820)),
        ('angebot', 'preis-gross', (270, 320, 1886, 1123)),
        ('verzeichnis', 'zertifikate-detail', (120, 0, 2056, 982)),
        ('leistungen', 'weg', (190, 24, 1930, 1810)),
    ]:
        with Image.open(FILM / 'practice/guetezeichen' / f'{shot}.webp') as screen:
            image = screen.crop(rect).convert('RGB')
            image.thumbnail((1600, 1600), Image.Resampling.LANCZOS)
            image.save(hero / f'guetezeichen-{name}.webp', quality=94)


def build(*, heroes_only=False, captions_only=False):
    if not captions_only:
        screenshots(RESOURCES / 'Public/Images/DeveloperTools')
    if not heroes_only:
        build_film('guetezeichen', captions_only=captions_only)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    mode = parser.add_mutually_exclusive_group()
    mode.add_argument('--heroes-only', action='store_true')
    mode.add_argument('--captions-only', action='store_true')
    build(**vars(parser.parse_args()))
