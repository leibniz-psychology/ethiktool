<?php

namespace App\Traits\Projectdetails;

use App\Traits\PageTrait;
use App\Traits\Contributors\ContributorsTrait;
use SimpleXMLElement;
use Symfony\Component\HttpFoundation\Request;

/** Contains all constants that are needed for the Projektdetails page, mainly the names for the form widgets and nodes. */
trait ProjectdetailsTrait
{
    use PageTrait;
    use ContributorsTrait;

    protected const string addresseeParticipants = 'participants';
    protected const string addresseeString = 'addresseeString';
    protected const string participantsString = 'participantsString';
    protected const string addresseeChildren = 'children';
    protected const string addresseeWards = 'wards';
    protected const string studyID = 'studyID';
    protected const string groupID = 'groupID';
    protected const string measureID = 'measureID';
    protected const string studyName = 'studyName';
    protected const string groupName = 'groupName';
    protected const string addressee = 'addressee'; // session key
    protected const string participant = 'participant'; // key for translation parameter that is added in the Form Type if both addressees are part of the translation
    protected const string addresseeType = 'addresseeType'; // translation key
    protected const string routePrefix = 'projectdetails/study/{studyID}/group/{groupID}/measure/{measureID}/';
    protected const string template = 'template'; // must equal one of the values in $templateChoices
    protected const string templateText = 'text'; // must equal one of the values in $templateTypes
    protected const array templateTypes = ['projectdetails.templateChoices.template' => 'template', 'projectdetails.templateChoices.text' => 'text', 'projectdetails.templateChoices.no' => 'no'];
    // data source
    protected const string dataSourceNode = 'dataSource';
    protected const string originNode = 'origin';
    protected const array originTypes = ['projectdetails.pages.dataSource.origin.types.new' => 'new', 'projectdetails.pages.dataSource.origin.types.existing' => 'existing'];
    protected const string originNew = 'new'; // value must equal one value in $originTypes
    protected const string originExisting = 'existing'; // value must equal one value in $originTypes
    protected const string originSourcesNode = 'originSources';
    protected const array originSourcesTypes = ['research','originSourcesOther','widespread','documents'];
    protected const string dataSourceVotesNode = 'dataSourceVotes';
    protected const string dataSourceCommitteeNode = 'dataSourceCommittee';
    protected const array dataSourceCommitteeTypes = ['projectdetails.pages.dataSource.dataSourceVotes.dataSourceCommittee.types.committeeSame' => 'committeeSame', 'projectdetails.pages.dataSource.dataSourceVotes.dataSourceCommittee.types.committeeOther' => 'committeeOther']; // values must equal the values of the following variables
    protected const string dataSourceCommitteeSame = 'committeeSame';
    protected const string dataSourceResultNode = 'committeeResult';
    protected const array dataSourceResultTypes = ['projectdetails.pages.dataSource.dataSourceVotes.dataSourceCommittee.committeeResult.types.positive' => 'positive', 'projectdetails.pages.dataSource.dataSourceVotes.dataSourceCommittee.committeeResult.types.negative' => 'negative', 'projectdetails.pages.dataSource.dataSourceVotes.dataSourceCommittee.committeeResult.types.noVote' => 'noVote'];
    protected const string dataSourceResultPositive = 'positive'; // value must equal one value in $dataSourceResultTypes
    protected const string dataSourceResultNegative = 'negative'; // value must equal one value in $dataSourceResultTypes
    protected const string dataSourceResultNoVote = 'noVote'; // value must equal one value in $dataSourceResultTypes
    protected const string committeeResultPositiveNode = 'resultPositive';
    protected const array committeeResultPositiveTypes = ['question','access','committeeResultPositiveOther'];
    protected const string committeeResultPositiveOther = 'committeeResultPositiveOther'; // value must equal one value in $committeeResultPositiveTypes
    protected const string committeeResultNegativeNode = 'resultNegative';
    protected const string voteContributorsNode = 'voteContributors';
    protected const string voteContributorsConfirm = 'voteContributorsConfirm';
    protected const string dataSetNode = 'dataSet';
    protected const string dataSetPDF = 'dataSetPDF';
    protected const string dataSourceProcedureNode = 'dataSourceProcedure';
    protected const string restrictionNode = 'restriction';
    protected const array restrictionTypes = ['projectdetails.pages.dataSource.restriction.types.free' => 'free', 'projectdetails.pages.dataSource.restriction.types.restricted' => 'restricted'];
    protected const string restrictionFree = 'free'; // value must equal one value in $restrictionTypes
    protected const string restrictionRestricted = 'restricted'; // value must equal one value in $restrictionTypes
    protected const string dataSourceAccessNode = 'dataSourceAccess';
    protected const array dataSourceAccessTypes = ['accessOwn','center','collect'];
    protected const string legitimizationNode = 'legitimization';
    protected const array legitimizationTypes = ['consentNew','consentExisting','conditions','contract','legalBasis','legitimizationOther'];
    protected const string legitimizationConsentNew = 'consentNew'; // value must equal one value in $legitimizationTypes
    protected const array legitimizationOtherTypes = ['consentExisting','conditions','contract','legalBasis','legitimizationOther'];
    protected const string dataSourceIdentificationNode = 'dataSourceIdentification';
    protected const array dataSourceIdentificationTypes = ['projectdetails.pages.dataSource.dataSourceIdentification.types.yes' => 'yes', 'projectdetails.pages.dataSource.dataSourceIdentification.types.partly' => 'partly', 'projectdetails.pages.dataSource.dataSourceIdentification.types.temporary' => 'temporary', 'projectdetails.pages.dataSource.dataSourceIdentification.types.no' => 'no'];
    protected const string dataSourceIdentificationNo = 'no'; // value must equal one value in $dataSourceIdentificationTypes
    protected const string publicationNode = 'publication';
    protected const array publicationTypes = ['projectdetails.pages.dataSource.publication.types.less' => 'less', 'projectdetails.pages.dataSource.publication.types.more' => 'more', 'projectdetails.pages.dataSource.publication.types.no' => 'no'];
    protected const string publicationLess = 'less'; // value must equal one value in $publicationTypes
    protected const array dataSourceBurdensRisksNodes = ['dataSourceBurdensRisks','dataSourceBurdensRisksContributors'];
    protected const string dataSourceBurdensRisks = 'dataSourceBurdensRisks'; // value must equal one value in $dataSourceBurdensRisksNodes
    protected const array projectdetailsNodes = ['groups','information','informationII','consent','measures','burdensRisks','compensation','texts','informationIII','legal','dataPrivacy','dataReuse','contributor']; // all projectdetails pages except data source. Must equal the node names
    // groups
    protected const string groupsNode = 'groups';
    protected const string minAge = 'minAge';
    protected const string maxAge = 'maxAge';
    protected const string unlimited = 'unlimited';
    protected const string examinedPeopleNode = 'examinedPeople';
    protected const string healthyExaminedNode = 'healthy'; // must equal one value in $examinedTypes
    protected const string wardsExaminedNode = 'wards'; // must equal one value in $examinedTypes
    protected const string dependentExaminedNode = 'dependent'; // must equal one value in $examinedTypes
    protected const string physicalExaminedNode = 'physical'; // must equal one value in $examinedTypes
    protected const string examinedConsentNode = 'examinedConsent'; // must equal one value in $examinedTypes
    protected const array examinedTypes = ['wards','examinedConsent','dependent','closedLecture','school','closedOther','physical','medical','institutional','vulnerable','otherVulnerable','otherPeople','healthy']; // selectable options
    protected const array examinedTypesAll = ['wards','examinedConsent','dependent','closed' => ['closedLecture','school','closedOther'],'physical','medical','institutional','vulnerable','otherVulnerable','otherPeople','healthy']; // selectable options by category
    protected const array examinedTypesOther = ['closedOther','otherVulnerable','otherPeople']; // values must equal the values in $examinedTypes
    protected const array examinedIcons = ['wards','examinedConsent','dependent','closed','closedOther','institutional','vulnerable','otherPeople','healthy'];
    protected const array dependentTypes = ['dependent','closedLecture','school','closedOther','medical','institutional']; // types for which additional info in consent must be given. Values must equal the values in $examinedTypes
    protected const string peopleDescription = 'peopleDescription';
    protected const string diseaseNode = 'disease';
    protected const string closedNode = 'closed';
    protected const string criteriaNode = 'criteria';
    protected const string noCriteriaNode=  'noCriteria';
    protected const string criteriaIncludeNode = 'include';
    protected const string criteriaExcludeNode = 'exclude';
    protected const string sampleSizeNode = 'sampleSize';
    protected const string sampleSizeTotalNode = 'total';
    protected const string sampleSizeFurtherNode = 'furtherParticulars';
    protected const string sampleSizePlanNode = 'sampleSizePlan';
    protected const string recruitment = 'recruitment';
    protected const array recruitmentTypes = ['spread','lecture','recruitmentPrivate','occupation','database','multiplier','gatekeeper','lectureOther','external','recruitmentOther']; // selectable options
    protected const array recruitmentTypesAll = ['recruitmentSelf' => ['spread','lecture','recruitmentPrivate','occupation','database'], 'contributorsOther' => ['multiplier','gatekeeper','lectureOther'],'external','recruitmentOther']; // selectable options by category
    protected const array recruitmentTypesOther = ['database','multiplier','gatekeeper','external','recruitmentOther']; // values must equal the values in $recruitmentTypes
    protected const array recruitmentIcons = ['spread','private','occupation','database','contributorsOther','multiplier','gatekeeper'];
    protected const string recruitmentTherapy = 'recruitmentTherapy'; // value must equal one value in $recruitmentTypes
    protected const string recruitmentContributors = 'recruitmentContributors'; // value must equal one value in $recruitmentTypes
    protected const string recruitmentFurther = 'recruitmentFurther';
    // information(II)
    protected const string informationNode = 'information';
    protected const string informationIINode = 'informationII';
    protected const array informationTypes = ['projectdetails.pages.information.type.written' => 'written', 'projectdetails.pages.information.type.writtenOral' => 'writtenOral', 'projectdetails.pages.information.type.oral' => 'oral', 'projectdetails.pages.information.type.informationOther' => 'informationOther'];
    protected const string pre = 'pre'; // pre information
    protected const array emptyPre = ['','pre'];
    // widget names for yes
    protected const string preType = 'preType'; // type of pre information
    protected const string informationOral = 'oral';
    protected const string informationOther = 'informationOther';
    protected const string preContent = 'preContent'; // extent of pre information
    protected const string complete = 'complete';
    protected const array preContentIncomplete = ['partial','deceit'];
    protected const string deceit = 'deceit'; // value must equal one value in $preContentIncomplete
    protected const string preComplete = 'preComplete'; // complete information afterward
    protected const string preCompleteType = 'preCompleteType'; // node name for type of complete information afterward
    protected const string preCompleteText = 'preCompleteText';
    protected const string preAbort = 'preAbort';
    protected const array preAbortTypes = ['projectdetails.pages.information.preAbort.type.abortContact' => 'abortContact', 'projectdetails.pages.information.preAbort.type.abortButton' => 'abortButton', 'projectdetails.pages.information.preAbort.type.abortOther' => 'abortOther', 'projectdetails.pages.information.preAbort.type.abortNo' => 'abortNo'];
    protected const string preAbortButton = 'abortButton'; // value must equal one value in $preAbortTypes
    protected const string preAbortOther = 'abortOther'; // value must equal one value in $preAbortTypes
    protected const string preAbortNo = 'abortNo'; // value must equal one value in $preAbortTypes
    protected const array preAbortDescriptions = ['abortOther','abortNo']; // values must equal the values of $preAbortTypes
    // widget names for no
    protected const string preText = 'preText';
    protected const string post = 'post';
    protected const string noPost = 'noPost';
    protected const array prePostArray = ['pre','post'];
    protected const string postType = 'postType';
    protected const string postText = 'postText';
    // other widgets
    protected const string attendanceNode = 'attendance';
    protected const string documentTranslationNode = 'documentTranslation';
    protected const array documentTranslationTypes = ['easy','translationOther'];
    protected const string documentTranslationEasy = 'easy'; // must equal one value in $documentTranslationTypes
    protected const string documentTranslationOther = 'translationOther'; // must equal one value in $documentTranslationTypes
    protected const string documentTranslationPDF = 'documentTranslationPDF';
    protected const string informationMeasuresNode = 'informationMeasures';
    // informationIII
    protected const string informationIIINode = 'informationIII';
    protected const array informationIIIInputsTypes = ['goals','infoBefore','infoAfter','explain'];
    // consent
    protected const string consentNode = 'consent';
    protected const string voluntaryNode = 'voluntary';
    protected const string voluntaryConsentNo = 'no'; // must equal one value in $voluntaryTypes and one in $consentTypes
    protected const array voluntaryTypes = ['projectdetails.pages.consent.voluntary.types.yes' => 'yes', 'projectdetails.pages.consent.voluntary.types.no' => 'no', 'projectdetails.pages.consent.voluntary.types.notApplicable' => 'notApplicable'];
    protected const string voluntaryEnsureNode = 'voluntaryEnsure';
    protected const array voluntaryEnsureTypes = ['relatable','absence','discuss','roleConflict','onetime','independent','substitute','voluntaryEnsureOther'];
    protected const array voluntaryEnsureTypesOther = ['discuss','substitute','voluntaryEnsureOther']; // values must equal the values in $voluntaryEnsureTypes
    protected const string discuss = 'discuss'; // value must equal one value in $voluntaryEnsureTypes
    protected const string voluntaryEnsureAbsence = 'absence'; // value must equal one value in $voluntaryEnsureTypes
    protected const string voluntaryEnsureOther = 'voluntaryEnsureOther'; // value must equal one value in $voluntaryEnsureTypes
    protected const array voluntaryEnsureClosed = ['substitute','independent']; // values must equal the values in $voluntaryEnsureTypes
    protected const string voluntaryConsentNotApplicable = 'notApplicable'; // must equal one value in $voluntaryTypes and one in $consentTypes
    protected const string consentWritten = 'written'; // must equal one of the values in $consentTypes
    protected const string consentOral = 'oral'; // must equal one of the values in $consentTypes
    protected const array consentTypesAll = ['written','digital','oral','other']; // must equal the values in $consentTypes; contains all types of consent where consent is given
    protected const string consentOther = 'other'; // must equal one of the values in $consentTypes
    protected const array consentTypes = ['projectdetails.pages.consent.consent.types.written' => 'written', 'projectdetails.pages.consent.consent.types.digital' => 'digital', 'projectdetails.pages.consent.consent.types.oral' => 'oral', 'projectdetails.pages.consent.consent.types.noConsent' => 'no', 'projectdetails.pages.consent.consent.types.notApplicable' => 'notApplicable', 'projectdetails.pages.consent.consent.types.other' => 'other'];
    protected const string consentOtherDescription = 'otherDescription';
    protected const string terminateConsNode = 'terminateCons';
    protected const string terminateConsParticipationNode = 'participation'; // description of terminate cons for participation document
    protected const string terminateParticipantsNode = 'terminateParticipants';
    protected const string terminateParticipantsOther = 'terminateParticipantsOther'; // must equal one value in terminateParticipantsTypes
    protected const array terminateParticipantsTypes = ['projectdetails.pages.consent.terminateParticipants.types.remove' => 'remove', 'projectdetails.pages.consent.terminateParticipants.types.removePartial' => 'removePartial', 'projectdetails.pages.consent.terminateParticipants.types.documentation' => 'documentation', 'projectdetails.pages.consent.terminateParticipants.types.choose' => 'choose', 'projectdetails.pages.consent.terminateParticipants.types.terminateParticipantsOther' => 'terminateParticipantsOther'];
    protected const string terminateCriteriaNode = 'terminateCriteria';
    protected const array terminateCriteriaTypes = ['malaise','regulation','time','attention','criteria','malfunction','behaviour','terminateCriteriaOther','presence','unnecessary'];
    protected const array terminateCriteriaOtherTypes = ['malaise','regulation','terminateCriteriaOther']; // values must equal the values ot $terminateCriteriaTypes
    protected const string terminateCriteriaOther = 'terminateCriteriaOther'; // must equal one value in $terminateCriteriaTypes
    protected const string chosen2Node = 'chosen2';
    // measures
    protected const string measuresNode = 'measures'; // used for page and for question on page
    protected const string measuresDescription = 'measuresDescription';
    protected const string measuresObservation = 'measuresObservation'; // must equal one key in $measuresInterventionsTypesAll[measures]
    protected const string measuresVideo = 'measuresVideo'; // must equal one key in $measuresInterventionsTypesAll[measures]
    protected const array measuresPhotoVideoAudio = ['photo','video','audio']; // values must equal values in $measuresDocumentationTypes
    protected const string measuresQuestionnaire = 'measuresQuestionnaire'; // must equal one key in $measuresInterventionsTypesAll[measures]
    protected const array interviewQuestionnaire = ['measuresInterview','measuresInterviewGroups','measuresQuestionnaire','measuresTest']; // values must equal the values of measuresInterventionTypes[measures]
    protected const array measuresBodyTypes = ['measuresBlood' => '', 'measuresSaliva' => '', 'measuresHair' => '', 'measuresSkin' => '', 'measuresBodyOther' => '']; // keys must equal the values of measuresInterventionsTypesAll[measures][measuresBody]
    protected const array measuresInterventionsTypes = ['measures' => ['measuresObservation','measuresInterview','measuresInterviewGroups','measuresQuestionnaire','measuresTest','measuresDecision','measuresRT','measuresEyetracking','measuresMotion','measuresBreathe','measuresEKG','measuresPulse','measuresEEG','measuresMEG','measuresMRT','measuresBrainOther','measuresInstrumentalOther','measuresBlood','measuresSaliva','measuresHair','measuresSkin','measuresBodyOther','measuresOther'], 'interventions' => ['noIntervention','interventionsQuestionnaire','everyday','vr','textmaterial','visual','auditive','tactile','olfactory','gustatory','stimuliOther','mental','physical','creative','tasksOther','feedback','stress','educational','psychological','psychotherapy','sport','therapy','stimulation','interventionOther','medical','invasiveExtract','interventionsOther']]; // selectable options
    protected const array measuresInterventionsTypesAll = ['measures' => ['measuresObservation','measuresInterview','measuresInterviewGroups','measuresQuestionnaire','measuresTest','measuresInstrumental' => ['measuresDecision','measuresRT','measuresEyetracking','measuresMotion','measuresBreathe','measuresHeart' => ['measuresEKG','measuresPulse'],'measuresBrain' => ['measuresEEG','measuresMEG','measuresMRT','measuresBrainOther'],'measuresInstrumentalOther'],'measuresBody' => ['measuresBlood','measuresSaliva','measuresHair','measuresSkin','measuresBodyOther'],'measuresOther'], 'interventions' => ['noIntervention','interventionsQuestionnaire','everyday','vr','stimuli' => ['textmaterial','visual','auditive','tactile','olfactory','gustatory','stimuliOther'],'tasks' => ['mental','physical','creative','tasksOther'],'feedback','stress','intervention' => ['educational','psychological','psychotherapy','sport','therapy','stimulation','interventionOther'],'invasive' => ['medical','invasiveExtract'],'interventionsOther']]; // selectable options by category
    protected const array measuresInterventionsOther = ['measures' => ['measuresObservation','measuresInterview','measuresInterviewGroups','measuresQuestionnaire','measuresTest','measuresBrainOther','measuresInstrumentalOther','measuresBodyOther','measuresOther'], 'interventions' => ['everyday','vr','textmaterial','visual','auditive','tactile','olfactory','gustatory','stimuliOther','stress','mental','physical','creative','tasksOther','feedback','educational','psychological','psychotherapy','sport','therapy','stimulation','interventionOther','medical','interventionsOther']];
    protected const array measuresInterventionsIcons = ['measures' => ['measuresObservation','measuresInterview','measuresQuestionnaire','measuresDecision','measuresEyetracking','measuresPulse'], 'interventions' => ['noIntervention','everyday','visual','mental','physical','feedback','stimulation','medical']];
    protected const string measuresFurtherNode = 'measuresFurther'; // node name for documentation, survey conduct and screening nodes
    protected const string measuresDocumentation = 'documentation';
    protected const array measuresDocumentationTypes = ['measuresObservation' => ['measuresObservationdocumentationNotes','measuresObservationdocumentationReport','measuresObservationdocumentationPhoto','measuresObservationdocumentationVideo','measuresObservationdocumentationAudio','measuresObservationdocumentationOther'], 'measuresInterview' => ['measuresInterviewdocumentationNotes','measuresInterviewdocumentationReport','measuresInterviewdocumentationVideo','measuresInterviewdocumentationAudio','measuresInterviewdocumentationOther'], 'measuresInterviewGroups' => ['measuresInterviewGroupsdocumentationNotes','measuresInterviewGroupsdocumentationReport','measuresInterviewGroupsdocumentationVideo','measuresInterviewGroupsdocumentationAudio','measuresInterviewGroupsdocumentationOther'], 'measuresTest' => ['measuresTestdocumentationPaper', 'measuresTestdocumentationDigital','measuresTestdocumentationVideo','measuresTestdocumentationAudio', 'measuresTestdocumentationOther']]; // keys must equal the values from $measuresInterventionTypes[measures]
    protected const string documentationOther = 'documentationOther';
    protected const string surveyConductNode = 'surveyConduct';
    protected const array surveyConductTypes = ['projectdetails.pages.measures.measuresInterventions.measures.surveyConduct.types.written' => 'written', 'projectdetails.pages.measures.measuresInterventions.measures.surveyConduct.types.oral' => 'oral', 'projectdetails.pages.measures.measuresInterventions.measures.surveyConduct.types.mixed' => 'mixed'];
    protected const string screeningNode = 'screening';
    protected const string geneNode = 'gene';
    protected const string measuresPDF = 'measuresPDF';
    protected const string locationNode = 'location';
    protected const array locationTypes = ['intern','extern','online','other'];
    protected const string locationOnline = 'online'; // must equal one value in $locationTypes
    protected const string interventionsNode = 'interventions';
    protected const string interventionsDescription = 'interventionsDescription';
    protected const string noIntervention = 'noIntervention'; // must equal one key in interventionsTypes
    protected const string interventionsPDF = 'interventionsPDF';
    protected const string otherSourcesNode = 'otherSources';
    protected const string otherSourcesPDF = 'otherSourcesPDF';
    protected const string loanNode = 'loan';
    protected const string loanReceipt = 'receipt';
    protected const string presenceNode = 'presence';
    protected const array presenceTypes = ['projectdetails.pages.measures.presence.types.yes' => 'yes', 'projectdetails.pages.measures.presence.types.partly' => 'partly', 'projectdetails.pages.measures.presence.types.no' => 'no'];
    protected const string presencePartly = 'partly'; // must equal one value in $presenceTypes
    protected const string presenceNo = 'no'; // must equal one value in $presenceTypes
    protected const string countryNode = 'country';
    protected const array countryTypes = ['domestic','foreign'];
    protected const string countryForeign = 'foreign'; // value must equal one value in $countryTypes
    protected const string durationNode = 'duration';
    protected const array durationTypes = ['measureTimeDays','measureTimeHours','measureTimeMinutes','breaksMinutes']; // must equal the values of the following variables
    protected const array durationMeasureTimeTypes = ['measureTimeDays','measureTimeHours','measureTimeMinutes']; // must equal the values of the following variables
    protected const string durationMeasureTimeDays = 'measureTimeDays';
    protected const string durationMeasureTimeHours = 'measureTimeHours';
    protected const string durationMeasureTimeMinutes = 'measureTimeMinutes';
    protected const string durationBreaks = 'breaksMinutes';
    protected const array durationMax = ['measureTimeDays' => 999, 'measureTimeHours' => 23, 'measureTimeMinutes' => 59, 'breaksMinutes' => 999]; // keys must equal the values of $durationTypes
    // burdens/risks
    protected const string burdensRisksNode = 'burdensRisks';
    protected const string burdensNode = 'burdens';
    protected const string burdensTypesNode = 'burdensType';
    protected const array burdensRisksTypes = ['burdens' => ['noBurdens','mental','emotional','physical','political','union','sexual','ethnic','income','health','genetic','illegal','burdensSensitiveOther','touch','integrity','otherBurdens'], 'risks' => ['noRisks','risksMental','risksMisinformation','risksCognitiveOther','risksEmotionalEmotional','risksEmotionalPsychological','risksEmotionalOther','risksExhaustion','risksIntegrity','risksMotion','risksStimuli','risksPhysicalOther','risksIncidental','risksSuspicion','risksEmployment','risksRelationship','risksLegal','risksSocialOther','otherRisks'], 'risksOccurrence' => ['noRisksOccurrence','risksOccurrenceContent','disease','implant','pregnant','allergy','exclusionOther','trigger','instruction','limit','occurrenceBeforeOther','contactContributors','contactInfo','contactOther','abort','simple','stay','firstAid','crisis','conditionOther','encourage','breaks','rectification','occurrenceAfterOther'],'risksTrigger' => ['triggerIntimate','burdensome','threat','crime','triggerOther'], 'burdensRisksContributors' => ['noBurdensRisksContributors','burdensRisksContributorsEmotional','burdensRisksContributorsPhysical','ethicalFinding','ethicalLegal','ethicalOther','burdensRisksContributorsOther'], 'burdensRisksUninvolved' => ['noBurdensRisksUninvolved','observation','burdensRisksUninvolvedPhysical','represent','institution','social','burdensRisksUninvolvedOther']]; // selectable options
    protected const array burdensRisksTypesAll = ['burdens' => ['noBurdens','mental','emotional','physical','burdensSensitive' => ['political','union','sexual','ethnic','income','health','genetic','illegal','burdensSensitiveOther'],'touch','integrity','otherBurdens'], 'risks' => ['noRisks','risksCognitive' => ['risksMental','risksMisinformation','risksCognitiveOther'],'risksEmotional' => ['risksEmotionalEmotional','risksEmotionalPsychological','risksEmotionalOther'],'risksPhysical' => ['risksExhaustion','risksIntegrity','risksMotion','risksStimuli','risksPhysicalOther'],'risksFinding' => ['risksIncidental','risksSuspicion'],'risksSocial' => ['risksEmployment','risksRelationship','risksLegal','risksSocialOther'],'otherRisks'], 'risksOccurrence' => ['noRisksOccurrence','occurrenceBefore' => ['exclusion' => ['risksOccurrenceContent','disease','implant','pregnant','allergy','exclusionOther'],'trigger','unitSide' => ['instruction','limit'],'occurrenceBeforeOther'],'occurrenceAfter' => ['contact' => ['contactContributors','contactInfo','contactOther'],'condition' => ['abort','simple','stay','firstAid','crisis','conditionOther'],'encourage','breaks','rectification','occurrenceAfterOther']], 'risksTrigger' => ['triggerIntimate','burdensome','threat','crime','triggerOther'], 'burdensRisksContributors' => ['noBurdensRisksContributors','burdensRisksContributorsEmotional','burdensRisksContributorsPhysical','ethical' => ['ethicalFinding','ethicalLegal','ethicalOther'],'burdensRisksContributorsOther'], 'burdensRisksUninvolved' => ['noBurdensRisksUninvolved','observation','burdensRisksUninvolvedPhysical','represent','institution','social','burdensRisksUninvolvedOther']]; // selectable options by category
    protected const array burdensRisksOther = ['burdens' => ['burdensSensitiveOther','otherBurdens'], 'risks' => ['risksCognitiveOther','risksEmotionalOther','risksPhysicalOther','risksSocialOther','otherRisks'], 'risksOccurrence' => ['allergy','exclusionOther','occurrenceBeforeOther','contactInfo','contactOther','conditionOther','occurrenceAfterOther'], 'risksTrigger' => ['burdensome','triggerOther'], 'burdensRisksContributors' => ['ethicalOther','burdensRisksContributorsOther'], 'burdensRisksUninvolved' => ['burdensRisksUninvolvedOther']];
    protected const array burdensRisksIcons = ['burdens' => ['noBurdens','mental','emotional','physical','burdensSensitive','touch','integrity'], 'risks' => ['risksMisinformation','risksEmotionalEmotional','risksExhaustion','risksFinding','risksSuspicion','risksSocial','risksLegal'], 'risksOccurrence' => ['exclusion','risksOccurrenceContent','disease','implant','trigger','limit','contactContributors','simple','encourage','rectification'], 'risksTrigger' => ['triggerOther'], 'burdensRisksContributors' => ['burdensRisksContributorsEmotional','burdensRisksContributorsPhysical','ethical','ethicalLegal'], 'burdensRisksUninvolved' => ['observation','burdensRisksContributorsPhysical','represent','institution','social']];
    protected const string risksFinding = 'risksFinding'; // value must equal one key in $burdensRisksTypesAll[risks]
    protected const string risksIncidental = 'risksIncidental'; // value must equal one value in $burdensRisksTypes[risks]
    protected const string risksOccurrenceNode = 'risksOccurrence';
    protected const string noRisksOccurrence = 'noRisksOccurrence'; // must equal one value in $burdensRisksTypes[risksOccurrence]
    protected const string risksTriggerNode = 'risksTrigger';
    protected const string risksNoMeasureNode = 'risksNoMeasure';
    protected const array risksNoMeasureTypes = ['notNecessary','notPossible','risksNoMeasureOther'];
    protected const string risksNoMeasureOther = 'risksNoMeasureOther'; // value must equal one value in $risksNoMeasureTypes
    protected const string risksAfterNode = 'risksAfter';
    protected const string burdensEveryday = 'burdensEveryday';
    protected const string risksNode = 'risks';
    protected const string risksTypesNode = 'risksType';
    protected const string burdensRisksContributorsNode = 'burdensRisksContributors';
    protected const string burdensRisksUninvolvedNode = 'burdensRisksUninvolved';
    protected const string burdensRisksCompensationNode = 'compensation';
    protected const string informingNode = 'informing';
    protected const array informingTypes = ['projectdetails.pages.burdensRisks.finding.informing.types.always' => 'always', 'projectdetails.pages.burdensRisks.finding.informing.types.consent' => 'consent', 'projectdetails.pages.burdensRisks.finding.informing.types.informingNo' => 'informingNo']; // values must equal the values of the following variables
    protected const string informingTemplate = 'informingTemplate';
    protected const array informingTypesTemplate = ['always','consent']; // values must equal the value of $informingTypes
    protected const string informingNo = 'informingNo';
    protected const string findingNode = 'finding';
    protected const string feedbackNode = 'feedback';
    // compensation
    protected const string compensationNode = 'compensation';
    protected const string compensationTypeNode = 'type';
    protected const string compensationNo = 'noCompensation';
    protected const string compensationMoney = 'money';
    protected const string compensationHours = 'hours';
    protected const string compensationLottery = 'lottery';
    protected const string compensationOther = 'compensationOther';
    protected const array compensationTypes = ['noCompensation','money','hours','lottery','voucher','compensationOther']; // must equal the values of the preceding variables
    protected const string lotteryStart = 'lotteryStart'; // name of text field for lottery title in awarding
    protected const string lotteryStartOtherDescription = 'lotteryStartOtherDescription'; // description of other option in lottery start
    protected const float valueMin = 0.01; // minimum for money and hours
    protected const float valueMax = 99999; // maximum for money and hours
    protected const array valueTypes = ['projectdetails.pages.compensation.amount.real' => 'real', 'projectdetails.pages.compensation.amount.flat' => 'flat'];
    protected const string valueSuffix = 'Value';
    protected const string amountSuffix = 'Amount';
    protected const string amountFlat = 'flat';
    protected const string terminateNode = 'terminate';
    protected const array terminateTypes = ['complete','partial']; // terminate types for which a compensation is definitely given
    protected const string terminateNothing = 'nothing';
    protected const string terminateOther = 'terminateOther';
    protected const string moneyHourAdditionalNode = 'additional';
    protected const string hourAdditionalNode2 = 'additional2';
    protected const string moneyFurther = 'moneyFurther';
    protected const string awardingNode = 'awarding';
    protected const array awardingTypes = ['money' => ['projectdetails.pages.compensation.awarding.money.immediately' => 'immediately','projectdetails.pages.compensation.awarding.money.later' => 'later', 'projectdetails.pages.compensation.awarding.money.transfer' => 'transfer', 'projectdetails.pages.compensation.awarding.money.external' => 'external', 'projectdetails.pages.compensation.awarding.money.moneyOther' => 'other'],
        'hours' => ['projectdetails.pages.compensation.awarding.hours.immediately' => 'immediately', 'projectdetails.pages.compensation.awarding.hours.post' => 'post', 'projectdetails.pages.compensation.awarding.hours.later' => 'later', 'projectdetails.pages.compensation.awarding.hours.hoursOther' => 'other'],
        'lottery' => ['projectdetails.pages.compensation.awarding.lottery.later' => 'later', 'projectdetails.pages.compensation.awarding.lottery.deliver' => 'deliver', 'projectdetails.pages.compensation.awarding.lottery.external' => 'external', 'projectdetails.pages.compensation.awarding.lottery.lotteryOther' => 'other'],
        'voucher' => ['projectdetails.pages.compensation.awarding.voucher.immediately' => 'immediately', 'projectdetails.pages.compensation.awarding.voucher.later' => 'later', 'projectdetails.pages.compensation.awarding.voucher.deliver' => 'deliver', 'projectdetails.pages.compensation.awarding.voucher.voucherOther' => 'other']];
    protected const string awardingLater = 'later'; // must equal one value of a subarray in $awardingType
    protected const string awardingDeliver = 'deliver'; // must equal one value of a subarray in $awardingType
    protected const array laterTypes = ['projectdetails.pages.compensation.awarding.laterEnd.code' => 'code', 'projectdetails.pages.compensation.awarding.laterEnd.name' => 'name', 'projectdetails.pages.compensation.awarding.laterEnd.laterEndOther' => 'laterEndOther'];
    protected const string laterEndOther = 'laterEndOther'; // must equal one value in $laterTypes
    protected const string laterTypesName = 'laterInformation'; // widget name
    protected const string laterOtherDescription = 'laterOtherDescription'; // widget name of later type other
    protected const array lotteryTypes = ['projectdetails.pages.compensation.awarding.lottery.result.types.eMail' => 'eMail', 'projectdetails.pages.compensation.awarding.lottery.result.types.mail' => 'mail', 'projectdetails.pages.compensation.awarding.lottery.result.types.phone' => 'phone', 'projectdetails.pages.compensation.awarding.lottery.result.types.local' => 'local', 'projectdetails.pages.compensation.awarding.lottery.result.types.resultOther' => 'resultOther'];
    protected const string lotteryResultOther = 'resultOther'; // must equal one value in $lotteryTypes
    protected const array lotteryDeliverTypes = ['projectdetails.pages.compensation.awarding.lottery.deliverTypes.mail' => 'mail', 'projectdetails.pages.compensation.awarding.lottery.deliverTypes.eMail' => 'eMail', 'projectdetails.pages.compensation.awarding.lottery.deliverTypes.local' => 'local'];
    protected const array voucherDeliverTypes = ['projectdetails.pages.compensation.awarding.voucher.deliverTypes.mail' => 'mail', 'projectdetails.pages.compensation.awarding.voucher.deliverTypes.eMail' => 'eMail'];
    protected const string awardingOtherDescription = 'awardingOtherDescription'; // widget name of text field for awarding description of other compensation
    protected const string compensationTextNode = 'furtherDescription';
    protected const string compensationVoluntaryNode = 'compensationVoluntary';
    protected const array compensationVoluntaryTypes = ['amount','inequality','income','loss','compensationVoluntaryOther','no'];
    protected const string compensationVoluntaryLoss = 'loss'; // value must equal one value in $compensationVoluntaryTypes
    protected const string compensationVoluntaryOther = 'compensationVoluntaryOther'; // value must equal one value in $compensationVoluntaryTypes
    protected const string compensationVoluntaryNo = 'no'; // value must equal one value in $compensationVoluntaryTypes
    // texts
    protected const string textsNode = 'texts';
    protected const string introNode = 'intro';
    protected const string introTemplate = 'introTemplate';
    protected const string goalsNode = 'goals';
    protected const string procedureNode = 'procedure';
    protected const string proNode = 'pro';
    protected const string proTemplate = 'proTemplate';
    protected const string proTemplateText = 'proTemplateText';
    protected const string conNode = 'con';
    protected const string conTemplate = 'conTemplate';
    protected const string findingTextNode = 'findingText';
    protected const string findingTemplate = 'findingTextTemplate';
    protected const string conflictTextNode = 'conflictText';
    // legal
    protected const string legalNode = 'legal';
    protected const string apparatusNode = 'apparatus';
    protected const string insuranceWayNode = 'insuranceWay';
    protected const array legalTypes = ['liability','insurance','apparatus','insuranceWay']; // must equal the values of the preceding variables
    // data privacy
    protected const string privacyNotApplicable = 'notApplicable'; // value of an option saying that the question is not applicable
    protected const string privacyNode = 'dataPrivacy';
    protected const string processingNode = 'processing';
    protected const string createNode = 'create';
    protected const string createTool = 'tool'; // must equal one value in $createTypes
    protected const string createSeparate = 'separate'; // must equal one value in $createTypes
    protected const string createSeparateLater = 'separateLater'; // must equal one value in $createTypes
    protected const array createTypes = ['projectdetails.pages.dataPrivacy.create.types.tool' => 'tool', 'projectdetails.pages.dataPrivacy.create.types.separate' => 'separate', 'projectdetails.pages.dataPrivacy.create.types.anonymous' => 'anonymous', 'projectdetails.pages.dataPrivacy.create.types.separateLater' => 'separateLater', 'projectdetails.pages.dataPrivacy.create.types.notApplicable' => 'notApplicable'];
    protected const string createVerificationNode = 'verification';
    protected const string addOwnNode = 'addOwn';
    protected const array verificationTypes = ['projectdetails.pages.dataPrivacy.create.verification.types.verified' => 'verified', 'projectdetails.pages.dataPrivacy.create.verification.types.unverified' => 'unverified'];
    protected const string confirmIntroNode = 'confirmIntro'; // confirm that introduction has been read, also used for data reuse
    protected const string responsibilityNode = 'responsibility';
    protected const array responsibilityTypes = ['projectdetails.pages.dataPrivacy.responsibility.types.onlyOwn' => 'onlyOwn', 'projectdetails.pages.dataPrivacy.responsibility.types.onlyOther' => 'onlyOther', 'projectdetails.pages.dataPrivacy.responsibility.types.multiple' => 'multiple', 'projectdetails.pages.dataPrivacy.responsibility.types.private' => 'private', 'projectdetails.pages.dataPrivacy.responsibility.types.notApplicable' => 'notApplicable'];
    protected const array responsibilityNotOwn = ['onlyOther','multiple','private']; // values must equal the values in $responsibilityTypes
    protected const array responsibilityPrivate = ['projectdetails.pages.dataPrivacy.responsibility.types.private' => 'private']; // must equal one element in $responsibilityTypes
    protected const string responsibilityOnlyOwn = 'onlyOwn'; // must equal one value in $responsibilityTypes
    protected const string responsibilityOtherOther = 'onlyOther'; // must equal one value in $responsibilityTypes
    protected const string responsibilityMultiple = 'multiple'; // must equal one value in $responsibilityTypes
    protected const string transferOutsideNode = 'transferOutside';
    protected const array transferOutsideTypes = ['projectdetails.pages.dataPrivacy.transferOutside.types.yes' => 'yes', 'projectdetails.pages.dataPrivacy.transferOutside.types.no' => 'no', 'projectdetails.pages.dataPrivacy.transferOutside.types.notApplicable' => 'notApplicable'];
    protected const string transferOutsideNo = 'no'; // must equal one value in $transferOutsideTypes
    protected const string dataOnlineNode = 'dataOnline'; // question whether ip-addresses are collected
    protected const array dataOnlineTypes = ['projectdetails.pages.dataPrivacy.dataOnline.types.ipTechnical' => 'ipTechnical', 'projectdetails.pages.dataPrivacy.dataOnline.types.ipResearch' => 'ipResearch', 'projectdetails.pages.dataPrivacy.dataOnline.types.ipNo' => 'ipNo'];
    protected const string dataOnlineTechnical = 'ipTechnical'; // must equal one value in $dataOnlineTypes
    protected const string dataOnlineResearch = 'ipResearch'; // must equal one value in $dataOnlineTypes
    protected const array dataOnlinePersonal = ['ipTechnical','ipResearch']; // must equal the values of the preceding variables
    protected const string dataOnlineProcessingNode = 'dataOnlineProcessing';
    protected const array dataOnlineProcessingTypes = ['projectdetails.pages.dataPrivacy.dataOnlineProcessing.types.separate' => 'separate', 'projectdetails.pages.dataPrivacy.dataOnlineProcessing.types.linked' => 'linked', 'projectdetails.pages.dataPrivacy.dataOnlineProcessing.types.research' => 'research'];
    protected const string dataOnlineProcessingLinked = 'linked'; // must equal one value in $dataOnlineProcessingTypes
    protected const string dataOnlineProcessingResearch = 'research'; // must equal one value in $dataOnlineProcessingTypes
    protected const string dataPersonalNode = 'dataPersonal'; // question whether research data are personal
    protected const array dataPersonalTypes = ['projectdetails.pages.dataPrivacy.dataPersonal.types.personal' => 'personal', 'projectdetails.pages.dataPrivacy.dataPersonal.types.personalMaybe' => 'personalMaybe', 'projectdetails.pages.dataPrivacy.dataPersonal.types.personalNo' => 'personalNo'];
    protected const string dataPersonalMaybe = 'personalMaybe'; // must equal one value in $dataPersonalTypes
    protected const string dataPersonalNo = 'personalNo'; // must equal one value in $dataPersonalTypes
    protected const array dataPersonal = ['personal','personalMaybe']; // values must equal the values in $dataPersonalTypes
    protected const string markingNode = 'marking'; // how the research data are marked
    protected const array markingTypes = ['projectdetails.pages.dataPrivacy.marking.types.consecutive' => 'consecutive', 'projectdetails.pages.dataPrivacy.marking.types.external' => 'external', 'projectdetails.pages.dataPrivacy.marking.types.internal' => 'internal', 'projectdetails.pages.dataPrivacy.marking.types.name' => 'name', 'projectdetails.pages.dataPrivacy.marking.types.no' => 'no', 'projectdetails.pages.dataPrivacy.marking.types.other' => 'other']; // values must equal the values of the following variables
    protected const array markingValues = ['consecutive','external','internal','name'];
    protected const string markingConsecutive = 'consecutive';
    protected const string markingExternal = 'external';
    protected const string markingInternal = 'internal';
    protected const string markingName = 'name';
    protected const string markingNo = 'no';
    protected const string markingOther = 'other';
    protected const array internalTypes = ['projectdetails.pages.dataPrivacy.marking.internal.types.pattern' => 'pattern', 'projectdetails.pages.dataPrivacy.marking.internal.types.own' => 'own', 'projectdetails.pages.dataPrivacy.marking.internal.types.contributors' => 'contributors'];
    protected const array markingSubTypes = ['external' => ['projectdetails.pages.dataPrivacy.marking.external.types.anonymous' => 'anonymous', 'projectdetails.pages.dataPrivacy.marking.external.types.list' => 'list', 'projectdetails.pages.dataPrivacy.marking.external.types.generation' => 'generation'], 'pattern' => ['projectdetails.pages.dataPrivacy.marking.internal.pattern.types.anonymous' => 'anonymous', 'projectdetails.pages.dataPrivacy.marking.internal.pattern.types.generation' => 'generation', 'projectdetails.pages.dataPrivacy.marking.internal.pattern.types.list' => 'list'], 'own' => ['projectdetails.pages.dataPrivacy.marking.internal.own.types.anonymous' => 'anonymous', 'projectdetails.pages.dataPrivacy.marking.internal.own.types.list' => 'list'], 'contributors' => ['projectdetails.pages.dataPrivacy.marking.internal.contributors.types.anonymous' => 'anonymous', 'projectdetails.pages.dataPrivacy.marking.internal.contributors.types.list' => 'list', 'projectdetails.pages.dataPrivacy.marking.internal.contributors.types.marking' => 'marking', 'projectdetails.pages.dataPrivacy.marking.internal.contributors.types.generation' => 'generation']]; // one subarray for external, three subarrays for internal
    protected const array markingDataResearchTypes = ['list','generation']; // must equal the values in sub-arrays of $markingSubTypes.
    protected const string markingList = 'list'; // must equal one value in sub-arrays of $markingSubTypes
    protected const string generation = 'generation'; // node name, must also equal one value in sub-arrays of $markingSubTypes
    protected const string codePersonal = 'codePersonal'; // node name, must also equal one value in sub-array of $markingSubTypes
    protected const string markingFurtherNode = 'markingFurther';
    protected const string markingSuffix = 'Second'; // suffix for marking widgets that are created twice
    protected const string listNode = 'list';
    protected const array listTypes = ['name','eMail','studentNumber','token','sona','prolific','listIP','listOther'];
    protected const string listOther = 'listOther'; // must equal one value in $listTypes
    protected const string dataResearchNode = 'dataResearch';
    protected const array dataResearchTypesAll = ['demographic','observation','survey','photo','video','audio','instrumental','ip','dataResearchOther','ethnic','political','union','sexual','brainStructure','biometric','health','genetic','bloodSample','saliva','hair','dataResearchSpecialOther'];
    protected const array dataResearchTypes = ['demographic','observation','survey','photo','video','audio','instrumental','ip','dataResearchOther']; // must equal the values in $dataResearchTypesAll
    protected const array dataSpecialTypes = ['ethnic','political','union','sexual','brainStructure','biometric','health','genetic','bloodSample','saliva','hair','dataResearchSpecialOther']; // must equal the values in $dataResearchTypesAll
    protected const array dataResearchTextFieldsAll = ['demographic','observation','survey','instrumental','dataResearchOther','biometric','health','dataResearchSpecialOther']; // options which need further description. Values must equal the values in $dataResearchTypes
    protected const array dataResearchTextFields = ['demographic','observation','survey','instrumental','dataResearchOther']; // must equal the values in $dataResearchTextFieldsAll
    protected const array dataSpecialTextFields = ['biometric','health','dataResearchSpecialOther']; // must equal the values in $dataResearchTextFieldsAll
    protected const string dataResearchSpecialOther = 'dataResearchSpecialOther'; // must equal one value in $dataResearchTypes
    protected const string anonymizationNode = 'anonymization';
    protected const array anonymizationTypes = ['grouping','convert','delete','alienate','preprocess','anonymizationOther','anonymizationNo'];
    protected const string anonymizationOther = 'anonymizationOther'; // must equal one value in $anonymizationTypes
    protected const string anonymizationNo = 'anonymizationNo'; // must equal one value in $anoymizationTypes
    protected const string storageNode = 'storage';
    protected const array storageTypes = ['projectdetails.pages.dataPrivacy.storage.types.delete' => 'delete', 'projectdetails.pages.dataPrivacy.storage.types.keep' => 'keep']; // values must equal the values of the following two variables
    protected const string storageDelete = 'delete';
    protected const string personalKeepNode = 'personalKeep';
    protected const array personalKeepTypes = ['documentation','reuse','teaching','demonstration'];
    protected const string personalKeepReuse = 'reuse'; // must equal one value in $personalKeepTypes
    protected const string personalKeepTeaching = 'teaching'; // must equal one value in $personalKeepTypes
    protected const string personalKeepDemonstration = 'demonstration'; // must equal one value in $personalKeepTypes
    protected const string personalKeepConsentNode = 'personalKeepConsent';
    protected const array personalKeepConsentTypes = ['projectdetails.pages.dataPrivacy.personalKeepConsent.types.obligatory' => 'obligatory', 'projectdetails.pages.dataPrivacy.personalKeepConsent.types.optional' => 'optional'];
    protected const string purposeResearchNode = 'purposeResearch';
    protected const array purposeResearchTypes = ['purposeNo','compensation','relatable','contact','technical'];
    protected const string purposeRelatable = 'relatable'; // must equal one value in $purposeResearchTypes
    protected const string purposeTechnical = 'technical'; // must equal one value in $purposeResearchTypes
    protected const string purposeNo = 'purposeNo'; // must equal one value in $purposeResearchTypes
    protected const string purposeFurtherNode = 'purposeFurther';
    protected const array purposeFurtherTypes = ['purposeNo','compensation','contact','contactResult','technical']; // values (except contactResult) must equal the values in $purposeResearchTypes
    protected const array allPurposeTypes = ['compensation','relatable','contact','contactResult','technical']; // $purposeResearchTypes and $purposeFurtherTypes merged, but without 'no purpose'. Separate variable to keep order of sub-questions
    protected const string purposeCompensation = 'compensation'; // must equal one value in $purposeResearchTypes or $purposeFurtherTypes
    protected const string relatableNode = 'relatableSub';
    protected const array relatableTypes = ['relatableContactResult','relatableFeedback','relatableDeletion','relatableLinking'];
    protected const string purposeDataNode = 'purposeData';
    protected const array purposeDataTypes = ['name','eMail','phone','address','studentNumber','token','sona','prolific','iban','purposeDataOther'];
    protected const string purposeDataOther = 'purposeDataOther'; // must equal one value in $purposeDataTypes
    protected const string markingRemoveNode = 'markingRemove';
    protected const array markingRemoveTypes = ['projectdetails.pages.dataPrivacy.markingRemove.types.markingRemoveImmediately' => 'markingRemoveImmediately', 'projectdetails.pages.dataPrivacy.markingRemove.types.markingRemoveLater' => 'markingRemoveLater'];
    protected const string markingRemoveLater = 'markingRemoveLater'; // must equal one value in $markingRemoveTypes
    protected const string laterDescription = 'laterDescription';
    protected const string markingRemoveMiddleNode = 'middle';
    protected const array markingRemoveMiddleTypes = ['middleList','middleCodeChange','middleCodeRemove','middleName'];
    protected const string personalRemoveNode = 'personalRemove';
    protected const array personalRemoveTypes = ['projectdetails.pages.dataPrivacy.personalRemove.types.immediately' => 'immediately', 'projectdetails.pages.dataPrivacy.personalRemove.types.keep' => 'keep', 'projectdetails.pages.dataPrivacy.personalRemove.types.keepFurther' => 'keepFurther'];
    protected const string personalRemoveImmediately = 'immediately'; // must equal one value in $personalRemoveTypes
    protected const string personalRemoveKeep = 'keep'; // must equal one value in $personalRemoveTypes
    protected const string keepDescription = 'keepDescription';
    protected const string accessNode = 'access';
    protected const array accessTypes = ['contributors','contributorsPart','institution','contributorsOther','accessExternal','dataService'];
    protected const string accessContributorsOther = 'contributorsOther'; // must equal one value in $accessTypes
    protected const array accessOthers = ['contributorsPart','institution']; // values must equal the values of $accessTypes
    protected const array accessOrderProcessing = ['contributorsOther','accessExternal','dataService']; // values must equal the values of $accessTypes. Access types for which order processing is asked
    protected const string orderProcessingNode = 'orderProcessing';
    protected const string orderProcessingKnownNode = 'orderProcessingKnown';
    protected const array orderProcessingKnownTypes = ['projectdetails.pages.dataPrivacy.orderProcessingKnown.types.knownYes' => 'knownYes','projectdetails.pages.dataPrivacy.orderProcessingKnown.types.knownPart' => 'knownPart', 'projectdetails.pages.dataPrivacy.orderProcessingKnown.types.knownNo' => 'knownNo'];
    protected const array orderProcessingYesTypes = ['knownYes','knownPart']; // value must equal the values in $orderProcessingKnownTypes
    protected const string orderProcessingDescriptionNode = 'orderProcessingDescription';
    protected const array orderProcessingKnownTexts = ['orderProcessingStart','orderProcessingMiddle','orderProcessingEnd'];
    protected const string codeCompensationNode = 'codeCompensation';
    protected const array codeCompensationTypes = ['projectdetails.pages.dataPrivacy.codeCompensation.types.codeExternal' => 'codeExternal', 'projectdetails.pages.dataPrivacy.codeCompensation.types.codeInternal' => 'codeInternal'];
    protected const string codeCompensationExternal = 'codeExternal'; // must equal one value in $codeCompensationTypes
    protected const string codeCompensationInternal = 'codeInternal'; // must equal one value in $codeCompensationTypes
    protected const array codeCompensationInternalTypes = ['projectdetails.pages.dataPrivacy.codeCompensation.codeInternal.types.pattern' => 'pattern', 'projectdetails.pages.dataPrivacy.codeCompensation.codeInternal.types.own' => 'own', 'projectdetails.pages.dataPrivacy.codeCompensation.codeInternal.types.contributors' => 'contributors'];
    protected const array codeCompensationSubTypes = ['external' => ['projectdetails.pages.dataPrivacy.codeCompensation.codeExternal.types.anonymous' => 'anonymous', 'projectdetails.pages.dataPrivacy.codeCompensation.codeExternal.types.generation' => 'generation'], 'pattern' => ['projectdetails.pages.dataPrivacy.codeCompensation.codeInternal.pattern.types.anonymous' => 'anonymous', 'projectdetails.pages.dataPrivacy.codeCompensation.codeInternal.pattern.types.generation' => 'generation'], 'contributors' => ['projectdetails.pages.dataPrivacy.codeCompensation.codeInternal.contributors.types.anonymous' => 'anonymous', 'projectdetails.pages.dataPrivacy.codeCompensation.codeInternal.contributors.types.generation' => 'generation']]; // one subarray for external, two subarrays for internal
    protected const array codeCompensationKeys = ['external','pattern','contributors']; // must equal the keys in $codeCompensationSubTypes and the values in $codeCompensationInternalTypes
    protected const string codeCompensationPersonal = 'codePersonal'; // node name
    protected const string processingFurtherNode = 'processingFurther';
    protected const string purposeNode = 'purpose';
    // data reuse
    protected const string dataReuseNode = 'dataReuse'; // used for page and for question on page
    protected const string disseminationNode = 'dissemination';
    protected const array disseminationTypes = ['journal','conference','scientific','report','meeting','thesis','disseminationOther'];
    protected const string disseminationThesis = 'thesis'; // must equal one value in $disseminationTypes
    protected const string disseminationOther = 'disseminationOther'; // must equal one value in $disseminationTypes
    protected const array dataReuseTypes = ['tool' => ['projectdetails.pages.dataReuse.dataReuse.types.yes' => 'yes', 'projectdetails.pages.dataReuse.dataReuse.types.no' => 'no'], 'noTool' => ['projectdetails.pages.dataReuse.dataReuse.types.anonymous' => 'anonymous', 'projectdetails.pages.dataReuse.dataReuse.types.anonymized' => 'anonymized', 'projectdetails.pages.dataReuse.dataReuse.types.personal' => 'personal', 'projectdetails.pages.dataReuse.dataReuse.types.no' => 'no']]; // one element if privacy document should/can be created by the tool and one if not
    protected const array dataReuseTypesYes = ['yes','anonymous','anonymized','personal']; // all 'yes' options for data reuse. Values must equal the values of sub-arrays of $dataReuseTypes
    protected const string dataReuseHowNode = 'dataReuseHow';
    protected const array dataReuseHowTypes = ['projectdetails.pages.dataReuse.dataReuseHow.types.class0' => 'class0', 'projectdetails.pages.dataReuse.dataReuseHow.types.class1' => 'class1', 'projectdetails.pages.dataReuse.dataReuseHow.types.class2' => 'class2', 'projectdetails.pages.dataReuse.dataReuseHow.types.class3' => 'class3', 'projectdetails.pages.dataReuse.dataReuseHow.types.own' => 'own'];
    protected const array dataReuseHowOwn = ['projectdetails.pages.dataReuse.dataReuseHow.types.own' => 'own']; // must equal one entry in $dataReuseHowTypes
    protected const string dataReuseSelfNode = 'dataReuseSelf';

    // functions

    /** Get the addressee from the current request. If the route parameters do not contain the current IDs of study, group and measure time point, use getAddressee.
     * @return string addressee
     */
    protected function getAddresseeFromRequest(Request $request): string
    {
        return $this->getAddressee($this->xmlToArray($this->getMeasureTimePointNode($request)->{self::groupsNode}));
    }

    /** Get the addressee from a groups array. Can be used if the route parameters of the request do not contain the study, group and measure time point IDs, otherwise getAddresseeFromRequest can be used.
     * @param array<string, mixed> $groups array containing the groups elements
     * @return string addressee
     */
    protected function getAddressee(array $groups): string
    {
        $examined = $groups[self::examinedPeopleNode];
        $isWards = $examined!=='' && array_key_exists(self::wardsExaminedNode,$examined);
        $maxAge = $this->getIntFromString($groups[self::maxAge],101); // if upper limit of minAge or maxAge is changed in groups template, it maybe has to be changed here, too
        return ($this->getIntFromString($groups[self::minAge],101)<14 || ($maxAge>=0 && $maxAge<18 && $isWards)) ? self::addresseeChildren : ($isWards ? self::addresseeWards : self::addresseeParticipants);
    }

    /** Returns the translated string for the addressee.
     * @param string $addressee translation key of the addressee
     * @param bool $isThirdParty if true, then the third party addressees are translated, otherwise the participants
     * @param bool $addPronoun if true and the $addressee is not participants, a pronoun is added at the start of the string
     * @param bool $onlyPronoun if \$isThirdParty is false and \$addPronoun is true, then, if true, only the pronoun is returned
     * @return string translated addressee
     */
    protected function getAddresseeString(string $addressee, bool $isThirdParty = true, bool $addPronoun = false, bool $onlyPronoun = false): string
    {
        $translationPrefix = 'projectdetails.addressee.';
        if ($onlyPronoun) {
            return $this->translateString($translationPrefix.'participants.pronoun');
        }
        return ($addPronoun && $addressee!==self::addresseeParticipants) ? $this->translateString($translationPrefix.'participants.pronoun'.$addressee).$this->translateString($translationPrefix.'participants.'.$addressee) : $this->translateString($translationPrefix.($isThirdParty ? 'thirdParties.' : 'participants.').$addressee);
    }

    /** Checks if the question for using a template is answered with either template or self-written text.
     * @param string $choice answer to the template question
     * @return bool true if either template or self-written text is chosen, false otherwise
     */
    protected function getTemplateChoice(string $choice): bool
    {
        return in_array($choice,[self::template,self::templateText],true);
    }

    /** Checks whether inputs in informationIII are necessary.
     * @param array|string $information array containing the information of the information page
     * @return bool true if inputs in informationIII are necessary, false otherwise
     */
    protected function getInformationIII(array|string $information): bool
    {
        if ($information!=='' && $information[self::pre]=='0') {
            $preContent = $information[self::preContent];
            return in_array($preContent,self::preContentIncomplete) && $information[self::preComplete][self::chosen]=='0';
        }
        return false;
    }

    /** Checks whether any option is selected such that voluntary ensure may be asked.
     * @param array<string, mixed> $groups array containing the information of the groups page
     * @return bool true if voluntary ensure may be asked, false otherwise
     */
    protected function getVoluntaryEnsure(array $groups): bool
    {
        $examined = $groups[self::examinedPeopleNode];
        $recruitment = $groups[self::recruitment];
        return $examined!=='' && array_intersect($this->flattenArray($examined),self::dependentTypes)!==[] || $recruitment!=='' && array_key_exists(self::recruitmentTherapy,$recruitment);
    }

    /** Checks whether a custom pdf for document translation needs to be added.
     * @param array<string, mixed> $informationArray array containing the information of the information page
     * @return bool true if a custom pdf needs to be added, false otherwise
     */
    protected function getDocumentTranslation(array $informationArray): bool
    {
        return array_key_exists(self::documentTranslationPDF, $informationArray) || array_key_exists(self::documentTranslationEasy,($informationArray[self::documentTranslationNode][self::descriptionNode] ?? '') ?: []);
    }

    // methods

    /** Adds a new node which is either a study, a group, or a measure time point node.
     * @param SimpleXMLElement $element node where the node gets appended
     * @param string $nodeName name of the node that is appended. Must equal 'study', 'group' or 'measureTimePoint'
     * @param string $nameContent content of the 'name' node of the created node if $nodeName equals 'study' or 'group'
     * @param int|null $copy index of node that should be copied (only nodes whose name equals $nodeName are counted) or null if an empty node should be created
     */
    protected function addMeasurement(SimpleXMLElement $element, string $nodeName, string $nameContent, ?int $copy = null): void
    {
        $isNotMeasure = $nodeName!==self::measureTimePointNode;
        if ($copy!==null) {
            $newNode = simplexml_import_dom(dom_import_simplexml($element)->appendChild(dom_import_simplexml($element->{$nodeName}[1]!==null ? $element->{$nodeName}[$copy] : $element->{$nodeName}) ->cloneNode(true)));
            $newNode->{self::nameNode} = $nameContent;
        } else {
            $newNode = $element->addChild($nodeName);
            $newNode->addChild(self::nameNode,$nameContent);
            if ($isNotMeasure) {
                foreach (array_merge($nodeName===self::studyNode ? [self::groupNode] : [],[self::measureTimePointNode]) as $type) {
                    $newNode = $newNode->addChild($type);
                    $newNode->addChild(self::nameNode);
                }
            }
            $this->addChosenNode($newNode->addChild(self::dataSourceNode),self::originNode); // data source
            foreach (self::projectdetailsNodes as $nodeName) {
                $newNode->addChild($nodeName);
            }
        }
    }

    /** For each value in $nodes, a child of \$element with the same name is created. This child is added another 'chosen' child.
     * @param SimpleXMLElement $element node where the children get appended
     * @param array $nodeNames names of the children
     */
    protected function addChildNodesChosen(SimpleXMLElement $element, array $nodeNames): void
    {
        foreach ($nodeNames as $name) {
            $element->addChild($name)->addChild(self::chosen);
        }
    }
}
