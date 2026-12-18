<?php

namespace App\Enums;

enum Role: string
{
    case Author = 'author';
    case Eic = 'eic';
    case Reviewer = 'reviewer';
    case LanguageEditor = 'language_editor';
    case Pi = 'pi';
    case ResearchAdmin = 'research_admin';
    case EvaluatorTechnical = 'evaluator_technical';
    case EvaluatorEthics = 'evaluator_ethics';
    case Director = 'director';
}
