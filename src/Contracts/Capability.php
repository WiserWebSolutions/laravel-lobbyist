<?php

namespace WiserWebSolutions\Lobbyist\Contracts;

/**
 * Discrete operations a driver may support.
 *
 * Drivers advertise the subset they can fulfil via
 * {@see LobbyistDriver::capabilities()}. Consumers can branch on
 * {@see LobbyistDriver::supports()} instead of type-checking each interface.
 */
enum Capability: string
{
    case GetDocumentContent = 'get_document_content';
    case GetCommitteeAssignments = 'get_committee_assignments';
    case GetContextualVote = 'get_contextual_vote';
    case ListSessionLegislators = 'list_session_legislators';
    case StreamCommitteeMeetings = 'stream_committee_meetings';
    case GetBillDocuments = 'get_bill_documents';
    case ListSessions = 'list_sessions';
    case ListBills = 'list_bills';
    case GetBill = 'get_bill';
    case ListVotes = 'list_votes';
    case GetVote = 'get_vote';
    case ListLegislators = 'list_legislators';
    case GetRepresentative = 'get_representative';
    case GetBillText = 'get_bill_text';
    case ListBillTextHistory = 'list_bill_text_history';
    case GetBillTextVersion = 'get_bill_text_version';
    case ListCommitteeAssignments = 'list_committee_assignments';
    case ListCommitteeMeetings = 'list_committee_meetings';
    case ListChamberSessionDays = 'list_chamber_session_days';
    case ListFloorCalendarEntries = 'list_floor_calendar_entries';
    case ListBillVotes = 'list_bill_votes';
    case ListBillChanges = 'list_bill_changes';
    case ListSponsoredBills = 'list_sponsored_bills';
    case ListDatasets = 'list_datasets';
    case GetDataset = 'get_dataset';
    case ListCommitteeVotes = 'list_committee_votes';
    case ListCommittees = 'list_committees';
    case ListBillUpdates = 'list_bill_updates';
}
