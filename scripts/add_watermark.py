#!/usr/bin/env python3
"""
ZipPDF - Script d'ajout de filigrane en mosaïque sur PDF
Version: 1.0.0
Date: 2026-01-20

Utilisation:
    python3 add_watermark.py input.pdf output.pdf "Texte du filigrane"

Dépendances:
    - PyPDF2
    - reportlab
"""

import sys
import os
from PyPDF2 import PdfReader, PdfWriter
from reportlab.pdfgen import canvas
from reportlab.lib.pagesizes import letter
from reportlab.lib.units import inch
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from io import BytesIO
import math


def create_watermark_page(text, page_width, page_height):
    """
    Crée une page PDF avec un filigrane en mosaïque diagonale

    Args:
        text (str): Texte du filigrane (peut contenir des \n)
        page_width (float): Largeur de la page
        page_height (float): Hauteur de la page

    Returns:
        BytesIO: Buffer contenant le PDF du filigrane
    """
    # Créer un buffer pour le PDF de filigrane
    watermark_buffer = BytesIO()

    # Créer le canvas
    c = canvas.Canvas(watermark_buffer, pagesize=(page_width, page_height))

    # Configuration du filigrane
    c.setFillColorRGB(0.7, 0.7, 0.7, alpha=0.3)  # Gris transparent
    c.setFont("Helvetica-Bold", 14)

    # Séparer le texte en lignes
    lines = text.split('\n')

    # Paramètres de la mosaïque
    angle = 45  # Angle en diagonale
    spacing_x = 200  # Espacement horizontal
    spacing_y = 150  # Espacement vertical

    # Calculer les dimensions nécessaires pour couvrir toute la page
    diagonal = math.sqrt(page_width**2 + page_height**2)

    # Nombre de répétitions nécessaires
    num_x = int(diagonal / spacing_x) + 3
    num_y = int(diagonal / spacing_y) + 3

    # Dessiner le filigrane en mosaïque
    c.saveState()

    # Point de départ (centré et décalé pour couvrir toute la page)
    start_x = -spacing_x
    start_y = -spacing_y

    for i in range(num_x):
        for j in range(num_y):
            x = start_x + (i * spacing_x)
            y = start_y + (j * spacing_y)

            # Positionner et pivoter
            c.saveState()
            c.translate(x, y)
            c.rotate(angle)

            # Dessiner chaque ligne du texte
            y_offset = 0
            line_height = 16

            for line in lines:
                c.drawCentredString(0, -y_offset, line.strip())
                y_offset += line_height

            c.restoreState()

    c.restoreState()
    c.save()

    # Remettre le buffer au début
    watermark_buffer.seek(0)
    return watermark_buffer


def add_watermark_to_pdf(input_path, output_path, watermark_text):
    """
    Ajoute un filigrane en mosaïque à toutes les pages d'un PDF

    Args:
        input_path (str): Chemin du PDF source
        output_path (str): Chemin du PDF de sortie
        watermark_text (str): Texte du filigrane

    Returns:
        bool: True si succès, False sinon
    """
    try:
        # Lire le PDF source
        pdf_reader = PdfReader(input_path)
        pdf_writer = PdfWriter()

        # Traiter chaque page
        for page_num in range(len(pdf_reader.pages)):
            page = pdf_reader.pages[page_num]

            # Obtenir les dimensions de la page
            page_width = float(page.mediabox.width)
            page_height = float(page.mediabox.height)

            # Créer le filigrane pour cette taille de page
            watermark_buffer = create_watermark_page(watermark_text, page_width, page_height)
            watermark_pdf = PdfReader(watermark_buffer)
            watermark_page = watermark_pdf.pages[0]

            # Fusionner le filigrane avec la page
            page.merge_page(watermark_page)

            # Ajouter la page au writer
            pdf_writer.add_page(page)

        # Écrire le fichier de sortie
        with open(output_path, 'wb') as output_file:
            pdf_writer.write(output_file)

        print(f"✓ PDF généré avec succès: {output_path}")
        return True

    except Exception as e:
        print(f"✗ Erreur lors de la génération du PDF: {str(e)}", file=sys.stderr)
        return False


def main():
    """
    Fonction principale
    """
    # Vérifier les arguments
    if len(sys.argv) != 4:
        print("Usage: python3 add_watermark.py <input.pdf> <output.pdf> <watermark_text>")
        sys.exit(1)

    input_pdf = sys.argv[1]
    output_pdf = sys.argv[2]
    watermark_text = sys.argv[3]

    # Vérifier que le fichier d'entrée existe
    if not os.path.exists(input_pdf):
        print(f"✗ Erreur: Le fichier {input_pdf} n'existe pas", file=sys.stderr)
        sys.exit(1)

    # Vérifier que le dossier de sortie existe
    output_dir = os.path.dirname(output_pdf)
    if output_dir and not os.path.exists(output_dir):
        try:
            os.makedirs(output_dir, exist_ok=True)
        except Exception as e:
            print(f"✗ Erreur: Impossible de créer le dossier {output_dir}: {str(e)}", file=sys.stderr)
            sys.exit(1)

    # Ajouter le filigrane
    success = add_watermark_to_pdf(input_pdf, output_pdf, watermark_text)

    # Code de sortie
    sys.exit(0 if success else 1)


if __name__ == "__main__":
    main()
