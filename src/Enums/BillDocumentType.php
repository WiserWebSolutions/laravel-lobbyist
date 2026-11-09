<?php

namespace WiserWebSolutions\Lobbyist\Enums;

enum BillDocumentType: string
{
    case CosponsorshipMemo = 'cosponsorship_memo';
    case SponsorMemo = 'sponsor_memo';
    case DearColleagueLetter = 'dear_colleague_letter';
    case OfficialSummary = 'official_summary';
    case FiscalNote = 'fiscal_note';
    case Analysis = 'analysis';
    case VetoMessage = 'veto_message';
    case Other = 'other';

    public function isMemo(): bool
    {
        return in_array($this, [self::CosponsorshipMemo, self::SponsorMemo, self::DearColleagueLetter], true);
    }
}
