<?php

namespace App\Traits\AppData;

use App\Traits\PageTrait;

/** Contains all constants that are needed for the application data pages, mainly the names for the form widgets and nodes. */
trait AppDataTrait
{
    use PageTrait;

    protected const string routePrefixAppData = 'appData/';
    // core data
    protected const string coreDataNode = 'coreData';
    protected const string applicationType = 'appType';
    protected const string projectTitleParticipation = 'projectTitleParticipation';
    protected const array projectTitleTypes = ['coreData.projectTitleParticipation.types.same' => 'same', 'coreData.projectTitleParticipation.types.different' => 'different', 'coreData.projectTitleParticipation.types.notApplicable' => 'notApplicable'];
    protected const string projectTitleNotApplicable = 'notApplicable'; // must equal one value in $projectTitleTypes
    protected const string projectTitleDifferent = 'different'; // must equal one of the values in $projectTitleTypes
    protected const string qualification = 'qualification';
    protected const string applicant = 'applicant';
    protected const string projectStart = 'projectStart';
    protected const string projectEnd = 'projectEnd';
    protected const string funding = 'funding';
    protected const string projectStartNext = 'projectStartNext';
    protected const string projectStartBegun = 'projectStartBegun';
    protected const string projectStartBegunConfirm = 'projectStartBegunConfirm';
    protected const string projectStartRetrospective = 'retrospective';
    protected const array begunCommittees = ['EUB','DLR','TUD','UH1','BICC','PHT','BTU','UHS']; // committees where review after start of the research project is possible
    protected const array begunConfirmCommittees = ['EUB','DLR','BICC']; // committees where contact to the committee for already started projects is required
    protected const array retrospectiveCommittees = ['TUD','UH1','PHT','BTU','UHS']; // committees where justification is needed why the research project has already started
    protected const array begunIncompleteCommittees = ['EUB','BICC']; // committees where review after start is possible, but project must not have been completed
    protected const string appNew = 'new';
    protected const array applicationTypes = ['coreData.appType.type.new' => 'new', 'coreData.appType.type.extended' => 'extended', 'coreData.appType.type.resubmission' => 'resubmission', 'coreData.appType.type.resubmissionGranted' => 'resubmissionGranted']; // values must equal the values of the preceding variables
    protected const array appExtendedResubmission = ['extended','resubmission','resubmissionGranted']; // values must equal the values of $appExtended and $appResubmission
    protected const string appTypeExtended = 'appTypeExtended';
    protected const array appTypeExReTypes = ['coreData.appTypeExtended.types.extendedSame' => 'extendedSame', 'coreData.appTypeExtended.types.extendedDifferent' => 'extendedDifferent'];
    protected const string applicationProcessNode = 'applicationProcess';
    protected const array applicationProcessTypes = ['coreData.applicationProcess.types.short' => 'short', 'coreData.applicationProcess.types.full' => 'full']; // values must equal the value of $reviewProcessShort and $reviewProcessFull in PageTrait
    protected const string shortDocsNode = 'shortDocs';
    protected const array shortDocsTypes = ['coreData.shortDocs.types.yes' => 'yes', 'coreData.shortDocs.types.no' => 'no', 'coreData.shortDocs.types.notApplicable' => 'notApplicable'];
    protected const string shortDocsYes = 'yes'; // must equal one value in $shortDocsTypes
    protected const string shortDocsNotApplicable = 'notApplicable'; // must equal one value in $shortDocsTypes
    protected const string supervisor = 'supervisor';
    protected const array committeeStudent = ['EUB','JGU','DLR','UH1','PHHD','SRH','BICC']; // committees where position can be 'student'
    protected const array committeeSupervisorPhD = ['EUB','PHHD','SRH']; // committees where a supervisor must be added if the position is PhD
    protected const array committeePhDnoLeaderData = ['PHHD','SRH']; // committee where tasks 'leader' or 'data' can not be selected if the position is PhD
    protected const array committeeNoStudent = ['PHHD','SRH']; // committees where the position can be student, but students cannot submit an application, i.e., 'complete form' is always disabled
    protected const array committeeSupport = ['TUC','EUB','JGU','DLR','TUD','UH1','UPB','PHHD','SRH','BICC','BTU','HTW','UOL','JHS','HZO','OFFIS','HIFMB','DLRO','IDMT','DFKIO','UHS','testCommittee']; // committees where the support question is asked
    protected const array committeeGuidelines = ['EUB','BICC']; // committees where the guidelines question is asked
    protected const string fundingQuali = 'fundingQuali'; // must equal one of the keys in $fundingChoices
    protected const array fundingResearchExternal = ['fundingResearch','fundingExternal']; // must equal two keys in $fundingChoices
    protected const array fundingTypes = ['fundingQuali' => 'coreData.funding.fundingQuali', 'fundingBudget' => 'coreData.funding.fundingBudget', 'fundingResearch' => 'coreData.funding.fundingResearch', 'fundingExternal' => 'coreData.funding.fundingExternal', 'fundingOther' => 'coreData.funding.fundingOther'];
    protected const string fundingStateNode = 'fundingState';
    protected const string fundingRequested = 'requested';
    protected const string requestedConfirm = 'requestedConfirm';
    protected const string studentConfirm = 'studentConfirm';
    protected const string conflictNode = 'conflict';
    protected const string supportNode = 'support';
    protected const string noSupport = 'noSupport'; // must equal one of the keys in $supportChoices
    protected const string supportCenter = 'supportCenter'; // must equal one of the keys in $supportChoices
    protected const string supportCommittee = 'supportCommittee'; // must equal one of the keys in $supportChoices
    protected const array supportTypes = ['noSupport' => 'coreData.support.type.noSupport', 'supportCommittee' => 'coreData.support.type.supportCommittee', 'supportCenter' => 'coreData.support.type.supportCenter', 'supportData' => 'coreData.support.type.supportData', 'supportOther' => 'coreData.support.type.supportOther'];
    protected const string permissionNode = 'permission';
    protected const array permissionTypes = ['coreData.permission.types.available' => 'available', 'coreData.permission.types.progress' => 'progress', 'coreData.permission.types.later' => 'later', 'coreData.permission.types.relevant' => 'relevant', 'coreData.permission.types.no' => 'no'];
    protected const string guidelinesNode = 'guidelines';
    protected const string settleNode = 'settle';
    protected const array settleTypes = ['cooperation','intellectual','dataManagement','dataProtection','settleNone'];
    protected const string settleNone = 'settleNone'; // must equal one value in $settleTypes
    // votes
    protected const string voteNode = 'votes';
    protected const string otherVote = 'otherVote';
    protected const string otherVoteText = 'description';
    protected const string otherVoteResult = 'otherVoteResult';
    protected const array otherVoteResultTypes = ['votes.otherVote.result.types.positive' => 'positive', 'votes.otherVote.result.types.negative' => 'negative', 'votes.otherVote.result.types.noVote' => 'noVote'];
    protected const string otherVoteResultNegative = 'negative'; // must equal one of the keys in $otherVoteResultTypes
    protected const string otherVoteResultDescription = 'otherVoteResultDescription';
    protected const string instVote = 'instVote';
    protected const string instReference = 'reference';
    protected const string instVoteText = 'instVoteText';
    // medicine
    protected const string medicine = 'medicine';
    protected const string physicianNode = 'physician';
    // summary
    protected const string summary = 'summary'; // node name and id of the widget
}
