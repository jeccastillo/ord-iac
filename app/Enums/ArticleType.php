<?php
namespace App\Enums;
enum ArticleType: string {
    case OriginalResearch='original_research'; case ReviewArticle='review_article'; case ShortCommunication='short_communication'; case CaseStudy='case_study';
    public function label(): string { return match($this) { self::OriginalResearch=>'Original research', self::ReviewArticle=>'Review article', self::ShortCommunication=>'Short communication', self::CaseStudy=>'Case study' }; }
}
