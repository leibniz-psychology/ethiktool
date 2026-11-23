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

    protected const addresseeParticipants = 'participants';
    protected const addresseeString = 'addresseeString';
    protected const participantsString = 'participantsString';
    protected const addresseeChildren = 'children';
    protected const addresseeWards = 'wards';
    protected const studyID = 'studyID';
    protected const groupID = 'groupID';
    protected const measureID = 'measureID';
    protected const studyName = 'studyName';
    protected const groupName = 'groupName';
    protected const addressee = 'addressee'; // session key
    protected const participant = 'participant'; // key for translation parameter that is added in the Form Type if both addressees are part of the translation
    protected const addresseeType = 'addresseeType'; // translation key
    protected const routePrefix = 'projectdetails/study/{studyID}/group/{groupID}/measure/{measureID}/';
    protected const template = 'template'; // must equal one of the values in $templateChoices
    protected const templateText = 'text'; // must equal one of the values in $templateTypes
    protected const templateTypes = ['projectdetails.templateChoices.template' => 'template', 'projectdetails.templateChoices.text' => 'text', 'projectdetails.templateChoices.no' => 'no'];
    // data source
    protected const dataSourceNode = 'dataSource';
    protected const originNode = 'origin';
    protected const originTypes = ['projectdetails.pages.dataSource.origin.types.new' => 'new', 'projectdetails.pages.dataSource.origin.types.existing' => 'existing'];
    protected const originNew = 'new'; // value must equal one value in $originTypes
    protected const originExisting = 'existing'; // value must equal one value in $originTypes
    protected const originSourcesNode = 'originSources';
    protected const originSourcesTypes = ['research','originSourcesOther','widespread','documents'];
    protected const dataSourceVotesNode = 'dataSourceVotes';
    protected const dataSourceCommitteeNode = 'dataSourceCommittee';
    protected const dataSourceCommitteeTypes = ['projectdetails.pages.dataSource.dataSourceVotes.dataSourceCommittee.types.committeeSame' => 'committeeSame', 'projectdetails.pages.dataSource.dataSourceVotes.dataSourceCommittee.types.committeeOther' => 'committeeOther']; // values must equal the values of the following variables
    protected const dataSourceCommitteeSame = 'committeeSame';
    protected const dataSourceResultNode = 'committeeResult';
    protected const dataSourceResultTypes = ['projectdetails.pages.dataSource.dataSourceVotes.dataSourceCommittee.committeeResult.types.positive' => 'positive', 'projectdetails.pages.dataSource.dataSourceVotes.dataSourceCommittee.committeeResult.types.negative' => 'negative', 'projectdetails.pages.dataSource.dataSourceVotes.dataSourceCommittee.committeeResult.types.noVote' => 'noVote'];
    protected const dataSourceResultPositive = 'positive'; // value must equal one value in $dataSourceResultTypes
    protected const dataSourceResultNegative = 'negative'; // value must equal one value in $dataSourceResultTypes
    protected const dataSourceResultNoVote = 'noVote'; // value must equal one value in $dataSourceResultTypes
    protected const committeeResultPositiveNode = 'resultPositive';
    protected const committeeResultPositiveTypes = ['question','access','committeeResultPositiveOther'];
    protected const committeeResultPositiveOther = 'committeeResultPositiveOther'; // value must equal one value in $committeeResultPositiveTypes
    protected const committeeResultNegativeNode = 'resultNegative';
    protected const voteContributorsNode = 'voteContributors';
    protected const voteContributorsConfirm = 'voteContributorsConfirm';
    protected const dataSetNode = 'dataSet';
    protected const dataSetPDF = 'dataSetPDF';
    protected const dataSourceProcedureNode = 'dataSourceProcedure';
    protected const restrictionNode = 'restriction';
    protected const restrictionTypes = ['projectdetails.pages.dataSource.restriction.types.free' => 'free', 'projectdetails.pages.dataSource.restriction.types.restricted' => 'restricted'];
    protected const restrictionFree = 'free'; // value must equal one value in $restrictionTypes
    protected const restrictionRestricted = 'restricted'; // value must equal one value in $restrictionTypes
    protected const dataSourceAccessNode = 'dataSourceAccess';
    protected const dataSourceAccessTypes = ['accessOwn','center','collect'];
    protected const legitimizationNode = 'legitimization';
    protected const legitimizationTypes = ['consentNew','consentExisting','conditions','contract','legalBasis','legitimizationOther'];
    protected const legitimizationConsentNew = 'consentNew'; // value must equal one value in $legitimizationTypes
    protected const legitimizationOtherTypes = ['consentExisting','conditions','contract','legalBasis','legitimizationOther'];
    protected const dataSourceIdentificationNode = 'dataSourceIdentification';
    protected const dataSourceIdentificationTypes = ['projectdetails.pages.dataSource.dataSourceIdentification.types.yes' => 'yes', 'projectdetails.pages.dataSource.dataSourceIdentification.types.partly' => 'partly', 'projectdetails.pages.dataSource.dataSourceIdentification.types.temporary' => 'temporary', 'projectdetails.pages.dataSource.dataSourceIdentification.types.no' => 'no'];
    protected const dataSourceIdentificationNo = 'no'; // value must equal one value in $dataSourceIdentificationTypes
    protected const publicationNode = 'publication';
    protected const publicationTypes = ['projectdetails.pages.dataSource.publication.types.less' => 'less', 'projectdetails.pages.dataSource.publication.types.more' => 'more', 'projectdetails.pages.dataSource.publication.types.no' => 'no'];
    protected const publicationLess = 'less'; // value must equal one value in $publicationTypes
    protected const dataSourceBurdensRisksNodes = ['dataSourceBurdensRisks','dataSourceBurdensRisksContributors'];
    protected const dataSourceBurdensRisks = 'dataSourceBurdensRisks'; // value must equal one value in $dataSourceBurdensRisksNodes
    protected const projectdetailsNodes = ['groups','information','informationII','consent','measures','burdensRisks','compensation','texts','informationIII','legal','dataPrivacy','dataReuse','contributor']; // all projectdetails pages except data source. Must equal the node names
    // groups
    protected const groupsNode = 'groups';
    protected const minAge = 'minAge';
    protected const maxAge = 'maxAge';
    protected const unlimited = 'unlimited';
    protected const examinedPeopleNode = 'examinedPeople';
    protected const healthyExaminedNode = 'healthy'; // must equal one value in $examinedTypes
    protected const wardsExaminedNode = 'wards'; // must equal one value in $examinedTypes
    protected const dependentExaminedNode = 'dependent'; // must equal one value in $examinedTypes
    protected const physicalExaminedNode = 'physical'; // must equal one value in $examinedTypes
    protected const examinedConsentNode = 'examinedConsent'; // must equal one value in $examinedTypes
    protected const examinedTypes = ['wards','examinedConsent','dependent','closedLecture','school','closedOther','physical','medical','institutional','vulnerable','otherVulnerable','otherPeople','healthy']; // selectable options
    protected const examinedTypesAll = ['wards','examinedConsent','dependent','closed' => ['closedLecture','school','closedOther'],'physical','medical','institutional','vulnerable','otherVulnerable','otherPeople','healthy']; // selectable options by category
    protected const examinedTypesOther = ['closedOther','otherVulnerable','otherPeople']; // values must equal the values in $examinedTypes
    protected const examinedIcons = ['wards','examinedConsent','dependent','closed','closedOther','institutional','vulnerable','otherPeople','healthy'];
    protected const dependentTypes = ['dependent','closedLecture','school','closedOther','medical','institutional']; // types for which additional info in consent must be given. Values must equal the values in $examinedTypes
    protected const peopleDescription = 'peopleDescription';
    protected const diseaseNode = 'disease';
    protected const closedNode = 'closed';
    protected const criteriaNode = 'criteria';
    protected const noCriteriaNode=  'noCriteria';
    protected const criteriaIncludeNode = 'include';
    protected const criteriaExcludeNode = 'exclude';
    protected const sampleSizeNode = 'sampleSize';
    protected const sampleSizeTotalNode = 'total';
    protected const sampleSizeFurtherNode = 'furtherParticulars';
    protected const sampleSizePlanNode = 'sampleSizePlan';
    protected const recruitment = 'recruitment';
    protected const recruitmentTypes = ['spread','lecture','recruitmentPrivate','occupation','database','multiplier','gatekeeper','lectureOther','external','recruitmentOther']; // selectable options
    protected const recruitmentTypesAll = ['recruitmentSelf' => ['spread','lecture','recruitmentPrivate','occupation','database'], 'contributorsOther' => ['multiplier','gatekeeper','lectureOther'],'external','recruitmentOther']; // selectable options by category
    protected const recruitmentTypesOther = ['database','multiplier','gatekeeper','external','recruitmentOther']; // values must equal the values in $recruitmentTypes
    protected const recruitmentIcons = ['spread','private','occupation','database','contributorsOther','multiplier','gatekeeper'];
    protected const recruitmentTherapy = 'recruitmentTherapy'; // value must equal one value in $recruitmentTypes
    protected const recruitmentContributors = 'recruitmentContributors'; // value must equal one value in $recruitmentTypes
    protected const recruitmentFurther = 'recruitmentFurther';
    // information(II)
    protected const informationNode = 'information';
    protected const informationIINode = 'informationII';
    protected const informationTypes = ['projectdetails.pages.information.type.written' => 'written', 'projectdetails.pages.information.type.writtenOral' => 'writtenOral', 'projectdetails.pages.information.type.oral' => 'oral', 'projectdetails.pages.information.type.informationOther' => 'informationOther'];
    protected const pre = 'pre'; // pre information
    protected const emptyPre = ['','pre'];
    // widget names for yes
    protected const preType = 'preType'; // type of pre information
    protected const informationOral = 'oral';
    protected const informationOther = 'informationOther';
    protected const preContent = 'preContent'; // extent of pre information
    protected const complete = 'complete';
    protected const preContentIncomplete = ['partial','deceit'];
    protected const deceit = 'deceit'; // value must equal one value in $preContentIncomplete
    protected const preComplete = 'preComplete'; // complete information afterward
    protected const preCompleteType = 'preCompleteType'; // node name for type of complete information afterward
    protected const preCompleteText = 'preCompleteText';
    protected const preAbort = 'preAbort';
    protected const preAbortTypes = ['projectdetails.pages.information.preAbort.type.abortContact' => 'abortContact', 'projectdetails.pages.information.preAbort.type.abortButton' => 'abortButton', 'projectdetails.pages.information.preAbort.type.abortOther' => 'abortOther', 'projectdetails.pages.information.preAbort.type.abortNo' => 'abortNo'];
    protected const preAbortButton = 'abortButton'; // value must equal one value in $preAbortTypes
    protected const preAbortOther = 'abortOther'; // value must equal one value in $preAbortTypes
    protected const preAbortNo = 'abortNo'; // value must equal one value in $preAbortTypes
    protected const preAbortDescriptions = ['abortOther','abortNo']; // values must equal the values of $preAbortTypes
    // widget names for no
    protected const preText = 'preText';
    protected const post = 'post';
    protected const noPost = 'noPost';
    protected const prePostArray = ['pre','post'];
    protected const postType = 'postType';
    protected const postText = 'postText';
    // other widgets
    protected const attendanceNode = 'attendance';
    protected const documentTranslationNode = 'documentTranslation';
    protected const documentTranslationTypes = ['easy','translationOther'];
    protected const documentTranslationEasy = 'easy'; // must equal one value in $documentTranslationTypes
    protected const documentTranslationOther = 'translationOther'; // must equal one value in $documentTranslationTypes
    protected const documentTranslationPDF = 'documentTranslationPDF';
    protected const informationMeasuresNode = 'informationMeasures';
    // informationIII
    protected const informationIIINode = 'informationIII';
    protected const informationIIIInputsTypes = ['goals','infoBefore','infoAfter','explain'];
    // consent
    protected const consentNode = 'consent';
    protected const voluntaryNode = 'voluntary';
    protected const voluntaryConsentNo = 'no'; // must equal one value in $voluntaryTypes and one in $consentTypes
    protected const voluntaryTypes = ['projectdetails.pages.consent.voluntary.types.yes' => 'yes', 'projectdetails.pages.consent.voluntary.types.no' => 'no', 'projectdetails.pages.consent.voluntary.types.notApplicable' => 'notApplicable'];
    protected const voluntaryEnsureNode = 'voluntaryEnsure';
    protected const voluntaryEnsureTypes = ['relatable','absence','discuss','roleConflict','onetime','independent','substitute','voluntaryEnsureOther'];
    protected const voluntaryEnsureTypesOther = ['discuss','substitute','voluntaryEnsureOther']; // values must equal the values in $voluntaryEnsureTypes
    protected const discuss = 'discuss'; // value must equal one value in $voluntaryEnsureTypes
    protected const voluntaryEnsureAbsence = 'absence'; // value must equal one value in $voluntaryEnsureTypes
    protected const voluntaryEnsureOther = 'voluntaryEnsureOther'; // value must equal one value in $voluntaryEnsureTypes
    protected const voluntaryEnsureClosed = ['substitute','independent']; // values must equal the values in $voluntaryEnsureTypes
    protected const voluntaryConsentNotApplicable = 'notApplicable'; // must equal one value in $voluntaryTypes and one in $consentTypes
    protected const consentWritten = 'written'; // must equal one of the values in $consentTypes
    protected const consentOral = 'oral'; // must equal one of the values in $consentTypes
    protected const consentTypesAll = ['written','digital','oral','other']; // must equal the values in $consentTypes; contains all types of consent where consent is given
    protected const consentOther = 'other'; // must equal one of the values in $consentTypes
    protected const consentTypes = ['projectdetails.pages.consent.consent.types.written' => 'written', 'projectdetails.pages.consent.consent.types.digital' => 'digital', 'projectdetails.pages.consent.consent.types.oral' => 'oral', 'projectdetails.pages.consent.consent.types.noConsent' => 'no', 'projectdetails.pages.consent.consent.types.notApplicable' => 'notApplicable', 'projectdetails.pages.consent.consent.types.other' => 'other'];
    protected const consentOtherDescription = 'otherDescription';
    protected const terminateConsNode = 'terminateCons';
    protected const terminateConsParticipationNode = 'participation'; // description of terminate cons for participation document
    protected const terminateParticipantsNode = 'terminateParticipants';
    protected const terminateParticipantsOther = 'terminateParticipantsOther'; // must equal one value in terminateParticipantsTypes
    protected const terminateParticipantsTypes = ['projectdetails.pages.consent.terminateParticipants.types.remove' => 'remove', 'projectdetails.pages.consent.terminateParticipants.types.removePartial' => 'removePartial', 'projectdetails.pages.consent.terminateParticipants.types.documentation' => 'documentation', 'projectdetails.pages.consent.terminateParticipants.types.choose' => 'choose', 'projectdetails.pages.consent.terminateParticipants.types.terminateParticipantsOther' => 'terminateParticipantsOther'];
    protected const terminateCriteriaNode = 'terminateCriteria';
    protected const terminateCriteriaTypes = ['malaise','regulation','time','attention','criteria','malfunction','behaviour','terminateCriteriaOther','presence','unnecessary'];
    protected const terminateCriteriaOtherTypes = ['malaise','regulation','terminateCriteriaOther']; // values must equal the values ot $terminateCriteriaTypes
    protected const terminateCriteriaOther = 'terminateCriteriaOther'; // must equal one value in $terminateCriteriaTypes
    protected const chosen2Node = 'chosen2';
    // measures
    protected const measuresNode = 'measures'; // used for page and for question on page
    protected const measuresDescription = 'measuresDescription';
    protected const measuresObservation = 'measuresObservation'; // must equal one key in $measuresInterventionsTypesAll[measures]
    protected const measuresVideo = 'measuresVideo'; // must equal one key in $measuresInterventionsTypesAll[measures]
    protected const measuresPhotoVideoAudio = ['photo','video','audio']; // values must equal values in $measuresDocumentationTypes
    protected const measuresQuestionnaire = 'measuresQuestionnaire'; // must equal one key in $measuresInterventionsTypesAll[measures]
    protected const interviewQuestionnaire = ['measuresInterview','measuresInterviewGroups','measuresQuestionnaire','measuresTest']; // values must equal the values of measuresInterventionTypes[measures]
    protected const measuresBodyTypes = ['measuresBlood' => '', 'measuresSaliva' => '', 'measuresHair' => '', 'measuresSkin' => '', 'measuresBodyOther' => '']; // keys must equal the values of measuresInterventionsTypesAll[measures][measuresBody]
    protected const measuresInterventionsTypes = ['measures' => ['measuresObservation','measuresInterview','measuresInterviewGroups','measuresQuestionnaire','measuresTest','measuresDecision','measuresRT','measuresEyetracking','measuresMotion','measuresBreathe','measuresEKG','measuresPulse','measuresEEG','measuresMEG','measuresMRT','measuresBrainOther','measuresInstrumentalOther','measuresBlood','measuresSaliva','measuresHair','measuresSkin','measuresBodyOther','measuresOther'], 'interventions' => ['noIntervention','interventionsQuestionnaire','everyday','vr','textmaterial','visual','auditive','tactile','olfactory','gustatory','stimuliOther','mental','physical','creative','tasksOther','feedback','stress','educational','psychological','psychotherapy','sport','therapy','stimulation','interventionOther','medical','invasiveExtract','interventionsOther']]; // selectable options
    protected const measuresInterventionsTypesAll = ['measures' => ['measuresObservation','measuresInterview','measuresInterviewGroups','measuresQuestionnaire','measuresTest','measuresInstrumental' => ['measuresDecision','measuresRT','measuresEyetracking','measuresMotion','measuresBreathe','measuresHeart' => ['measuresEKG','measuresPulse'],'measuresBrain' => ['measuresEEG','measuresMEG','measuresMRT','measuresBrainOther'],'measuresInstrumentalOther'],'measuresBody' => ['measuresBlood','measuresSaliva','measuresHair','measuresSkin','measuresBodyOther'],'measuresOther'], 'interventions' => ['noIntervention','interventionsQuestionnaire','everyday','vr','stimuli' => ['textmaterial','visual','auditive','tactile','olfactory','gustatory','stimuliOther'],'tasks' => ['mental','physical','creative','tasksOther'],'feedback','stress','intervention' => ['educational','psychological','psychotherapy','sport','therapy','stimulation','interventionOther'],'invasive' => ['medical','invasiveExtract'],'interventionsOther']]; // selectable options by category
    protected const measuresInterventionsOther = ['measures' => ['measuresObservation','measuresInterview','measuresInterviewGroups','measuresQuestionnaire','measuresTest','measuresBrainOther','measuresInstrumentalOther','measuresBodyOther','measuresOther'], 'interventions' => ['everyday','vr','textmaterial','visual','auditive','tactile','olfactory','gustatory','stimuliOther','stress','mental','physical','creative','tasksOther','feedback','educational','psychological','psychotherapy','sport','therapy','stimulation','interventionOther','medical','interventionsOther']];
    protected const measuresInterventionsIcons = ['measures' => ['measuresObservation','measuresInterview','measuresQuestionnaire','measuresDecision','measuresEyetracking','measuresPulse'], 'interventions' => ['noIntervention','everyday','visual','mental','physical','feedback','stimulation','medical']];
    protected const measuresFurtherNode = 'measuresFurther'; // node name for documentation, survey conduct and screening nodes
    protected const measuresDocumentation = 'documentation';
    protected const measuresDocumentationTypes = ['measuresObservation' => ['measuresObservationdocumentationNotes','measuresObservationdocumentationReport','measuresObservationdocumentationPhoto','measuresObservationdocumentationVideo','measuresObservationdocumentationAudio','measuresObservationdocumentationOther'], 'measuresInterview' => ['measuresInterviewdocumentationNotes','measuresInterviewdocumentationReport','measuresInterviewdocumentationVideo','measuresInterviewdocumentationAudio','measuresInterviewdocumentationOther'], 'measuresInterviewGroups' => ['measuresInterviewGroupsdocumentationNotes','measuresInterviewGroupsdocumentationReport','measuresInterviewGroupsdocumentationVideo','measuresInterviewGroupsdocumentationAudio','measuresInterviewGroupsdocumentationOther'], 'measuresTest' => ['measuresTestdocumentationPaper', 'measuresTestdocumentationDigital','measuresTestdocumentationVideo','measuresTestdocumentationAudio', 'measuresTestdocumentationOther']]; // keys must equal the values from $measuresInterventionTypes[measures]
    protected const documentationOther = 'documentationOther';
    protected const surveyConductNode = 'surveyConduct';
    protected const surveyConductTypes = ['projectdetails.pages.measures.measuresInterventions.measures.surveyConduct.types.written' => 'written', 'projectdetails.pages.measures.measuresInterventions.measures.surveyConduct.types.oral' => 'oral', 'projectdetails.pages.measures.measuresInterventions.measures.surveyConduct.types.mixed' => 'mixed'];
    protected const screeningNode = 'screening';
    protected const geneNode = 'gene';
    protected const measuresPDF = 'measuresPDF';
    protected const locationNode = 'location';
    protected const locationTypes = ['intern','extern','online','other'];
    protected const locationOnline = 'online'; // must equal one value in $locationTypes
    protected const interventionsNode = 'interventions';
    protected const interventionsDescription = 'interventionsDescription';
    protected const noIntervention = 'noIntervention'; // must equal one key in interventionsTypes
    protected const interventionsPDF = 'interventionsPDF';
    protected const otherSourcesNode = 'otherSources';
    protected const otherSourcesPDF = 'otherSourcesPDF';
    protected const loanNode = 'loan';
    protected const loanReceipt = 'receipt';
    protected const presenceNode = 'presence';
    protected const presenceTypes = ['projectdetails.pages.measures.presence.types.yes' => 'yes', 'projectdetails.pages.measures.presence.types.partly' => 'partly', 'projectdetails.pages.measures.presence.types.no' => 'no'];
    protected const presencePartly = 'partly'; // must equal one value in $presenceTypes
    protected const presenceNo = 'no'; // must equal one value in $presenceTypes
    protected const countryNode = 'country';
    protected const countryTypes = ['domestic','foreign'];
    protected const countryForeign = 'foreign'; // value must equal one value in $countryTypes
    protected const durationNode = 'duration';
    protected const durationTypes = ['measureTimeDays','measureTimeHours','measureTimeMinutes','breaksMinutes']; // must equal the values of the following variables
    protected const durationMeasureTimeTypes = ['measureTimeDays','measureTimeHours','measureTimeMinutes']; // must equal the values of the following variables
    protected const durationMeasureTimeDays = 'measureTimeDays';
    protected const durationMeasureTimeHours = 'measureTimeHours';
    protected const durationMeasureTimeMinutes = 'measureTimeMinutes';
    protected const durationBreaks = 'breaksMinutes';
    protected const durationMax = ['measureTimeDays' => 999, 'measureTimeHours' => 23, 'measureTimeMinutes' => 59, 'breaksMinutes' => 999]; // keys must equal the values of $durationTypes
    // burdens/risks
    protected const burdensRisksNode = 'burdensRisks';
    protected const burdensNode = 'burdens';
    protected const burdensTypesNode = 'burdensType';
    protected const burdensRisksTypes = ['burdens' => ['noBurdens','mental','emotional','physical','political','union','sexual','ethnic','income','health','genetic','illegal','burdensSensitiveOther','touch','integrity','otherBurdens'], 'risks' => ['noRisks','risksMental','risksMisinformation','risksCognitiveOther','risksEmotionalEmotional','risksEmotionalPsychological','risksEmotionalOther','risksExhaustion','risksIntegrity','risksMotion','risksStimuli','risksPhysicalOther','risksIncidental','risksSuspicion','risksEmployment','risksRelationship','risksLegal','risksSocialOther','otherRisks'], 'risksOccurrence' => ['noRisksOccurrence','risksOccurrenceContent','disease','implant','pregnant','allergy','exclusionOther','trigger','instruction','limit','occurrenceBeforeOther','contactContributors','contactInfo','contactOther','abort','simple','stay','firstAid','crisis','conditionOther','encourage','breaks','rectification','occurrenceAfterOther'],'risksTrigger' => ['triggerIntimate','burdensome','threat','crime','triggerOther'], 'burdensRisksContributors' => ['noBurdensRisksContributors','burdensRisksContributorsEmotional','burdensRisksContributorsPhysical','ethicalFinding','ethicalLegal','ethicalOther','burdensRisksContributorsOther'], 'burdensRisksUninvolved' => ['noBurdensRisksUninvolved','observation','burdensRisksUninvolvedPhysical','represent','institution','social','burdensRisksUninvolvedOther']]; // selectable options
    protected const burdensRisksTypesAll = ['burdens' => ['noBurdens','mental','emotional','physical','burdensSensitive' => ['political','union','sexual','ethnic','income','health','genetic','illegal','burdensSensitiveOther'],'touch','integrity','otherBurdens'], 'risks' => ['noRisks','risksCognitive' => ['risksMental','risksMisinformation','risksCognitiveOther'],'risksEmotional' => ['risksEmotionalEmotional','risksEmotionalPsychological','risksEmotionalOther'],'risksPhysical' => ['risksExhaustion','risksIntegrity','risksMotion','risksStimuli','risksPhysicalOther'],'risksFinding' => ['risksIncidental','risksSuspicion'],'risksSocial' => ['risksEmployment','risksRelationship','risksLegal','risksSocialOther'],'otherRisks'], 'risksOccurrence' => ['noRisksOccurrence','occurrenceBefore' => ['exclusion' => ['risksOccurrenceContent','disease','implant','pregnant','allergy','exclusionOther'],'trigger','unitSide' => ['instruction','limit'],'occurrenceBeforeOther'],'occurrenceAfter' => ['contact' => ['contactContributors','contactInfo','contactOther'],'condition' => ['abort','simple','stay','firstAid','crisis','conditionOther'],'encourage','breaks','rectification','occurrenceAfterOther']], 'risksTrigger' => ['triggerIntimate','burdensome','threat','crime','triggerOther'], 'burdensRisksContributors' => ['noBurdensRisksContributors','burdensRisksContributorsEmotional','burdensRisksContributorsPhysical','ethical' => ['ethicalFinding','ethicalLegal','ethicalOther'],'burdensRisksContributorsOther'], 'burdensRisksUninvolved' => ['noBurdensRisksUninvolved','observation','burdensRisksUninvolvedPhysical','represent','institution','social','burdensRisksUninvolvedOther']]; // selectable options by category
    protected const burdensRisksOther = ['burdens' => ['burdensSensitiveOther','otherBurdens'], 'risks' => ['risksCognitiveOther','risksEmotionalOther','risksPhysicalOther','risksSocialOther','otherRisks'], 'risksOccurrence' => ['allergy','exclusionOther','occurrenceBeforeOther','contactInfo','contactOther','conditionOther','occurrenceAfterOther'], 'risksTrigger' => ['burdensome','triggerOther'], 'burdensRisksContributors' => ['ethicalOther','burdensRisksContributorsOther'], 'burdensRisksUninvolved' => ['burdensRisksUninvolvedOther']];
    protected const burdensRisksIcons = ['burdens' => ['noBurdens','mental','emotional','physical','burdensSensitive','touch','integrity'], 'risks' => ['risksMisinformation','risksEmotionalEmotional','risksExhaustion','risksFinding','risksSuspicion','risksSocial','risksLegal'], 'risksOccurrence' => ['exclusion','risksOccurrenceContent','disease','implant','trigger','limit','contactContributors','simple','encourage','rectification'], 'risksTrigger' => ['triggerOther'], 'burdensRisksContributors' => ['burdensRisksContributorsEmotional','burdensRisksContributorsPhysical','ethical','ethicalLegal'], 'burdensRisksUninvolved' => ['observation','burdensRisksContributorsPhysical','represent','institution','social']];
    protected const risksFinding = 'risksFinding'; // value must equal one key in $burdensRisksTypesAll[risks]
    protected const risksIncidental = 'risksIncidental'; // value must equal one value in $burdensRisksTypes[risks]
    protected const risksOccurrenceNode = 'risksOccurrence';
    protected const noRisksOccurrence = 'noRisksOccurrence'; // must equal one value in $burdensRisksTypes[risksOccurrence]
    protected const risksTriggerNode = 'risksTrigger';
    protected const risksNoMeasureNode = 'risksNoMeasure';
    protected const risksNoMeasureTypes = ['notNecessary','notPossible','risksNoMeasureOther'];
    protected const risksNoMeasureOther = 'risksNoMeasureOther'; // value must equal one value in $risksNoMeasureTypes
    protected const risksAfterNode = 'risksAfter';
    protected const burdensEveryday = 'burdensEveryday';
    protected const risksNode = 'risks';
    protected const risksTypesNode = 'risksType';
    protected const burdensRisksContributorsNode = 'burdensRisksContributors';
    protected const burdensRisksUninvolvedNode = 'burdensRisksUninvolved';
    protected const burdensRisksCompensationNode = 'compensation';
    protected const informingNode = 'informing';
    protected const informingTypes = ['projectdetails.pages.burdensRisks.finding.informing.types.always' => 'always', 'projectdetails.pages.burdensRisks.finding.informing.types.consent' => 'consent', 'projectdetails.pages.burdensRisks.finding.informing.types.informingNo' => 'informingNo']; // values must equal the values of the following variables
    protected const informingTemplate = 'informingTemplate';
    protected const informingTypesTemplate = ['always','consent']; // values must equal the value of $informingTypes
    protected const informingNo = 'informingNo';
    protected const findingNode = 'finding';
    protected const feedbackNode = 'feedback';
    // compensation
    protected const compensationNode = 'compensation';
    protected const compensationTypeNode = 'type';
    protected const compensationNo = 'noCompensation';
    protected const compensationMoney = 'money';
    protected const compensationHours = 'hours';
    protected const compensationLottery = 'lottery';
    protected const compensationOther = 'compensationOther';
    protected const compensationTypes = ['noCompensation','money','hours','lottery','voucher','compensationOther']; // must equal the values of the preceding variables
    protected const lotteryStart = 'lotteryStart'; // name of text field for lottery title in awarding
    protected const lotteryStartOtherDescription = 'lotteryStartOtherDescription'; // description of other option in lottery start
    protected const valueMin = 0.01; // minimum for money and hours
    protected const valueMax = 99999; // maximum for money and hours
    protected const valueTypes = ['projectdetails.pages.compensation.amount.real' => 'real', 'projectdetails.pages.compensation.amount.flat' => 'flat'];
    protected const valueSuffix = 'Value';
    protected const amountSuffix = 'Amount';
    protected const amountFlat = 'flat';
    protected const terminateNode = 'terminate';
    protected const terminateTypes = ['complete','partial']; // terminate types for which a compensation is definitely given
    protected const terminateNothing = 'nothing';
    protected const terminateOther = 'terminateOther';
    protected const moneyHourAdditionalNode = 'additional';
    protected const hourAdditionalNode2 = 'additional2';
    protected const moneyFurther = 'moneyFurther';
    protected const awardingNode = 'awarding';
    protected const awardingTypes = ['money' => ['projectdetails.pages.compensation.awarding.money.immediately' => 'immediately','projectdetails.pages.compensation.awarding.money.later' => 'later', 'projectdetails.pages.compensation.awarding.money.transfer' => 'transfer', 'projectdetails.pages.compensation.awarding.money.external' => 'external', 'projectdetails.pages.compensation.awarding.money.moneyOther' => 'other'],
        'hours' => ['projectdetails.pages.compensation.awarding.hours.immediately' => 'immediately', 'projectdetails.pages.compensation.awarding.hours.post' => 'post', 'projectdetails.pages.compensation.awarding.hours.later' => 'later', 'projectdetails.pages.compensation.awarding.hours.hoursOther' => 'other'],
        'lottery' => ['projectdetails.pages.compensation.awarding.lottery.later' => 'later', 'projectdetails.pages.compensation.awarding.lottery.deliver' => 'deliver', 'projectdetails.pages.compensation.awarding.lottery.external' => 'external', 'projectdetails.pages.compensation.awarding.lottery.lotteryOther' => 'other'],
        'voucher' => ['projectdetails.pages.compensation.awarding.voucher.immediately' => 'immediately', 'projectdetails.pages.compensation.awarding.voucher.later' => 'later', 'projectdetails.pages.compensation.awarding.voucher.deliver' => 'deliver', 'projectdetails.pages.compensation.awarding.voucher.voucherOther' => 'other']];
    protected const awardingLater = 'later'; // must equal one value of a subarray in $awardingType
    protected const awardingDeliver = 'deliver'; // must equal one value of a subarray in $awardingType
    protected const laterTypes = ['projectdetails.pages.compensation.awarding.laterEnd.code' => 'code', 'projectdetails.pages.compensation.awarding.laterEnd.name' => 'name', 'projectdetails.pages.compensation.awarding.laterEnd.laterEndOther' => 'laterEndOther'];
    protected const laterEndOther = 'laterEndOther'; // must equal one value in $laterTypes
    protected const laterTypesName = 'laterInformation'; // widget name
    protected const laterOtherDescription = 'laterOtherDescription'; // widget name of later type other
    protected const lotteryTypes = ['projectdetails.pages.compensation.awarding.lottery.result.types.eMail' => 'eMail', 'projectdetails.pages.compensation.awarding.lottery.result.types.mail' => 'mail', 'projectdetails.pages.compensation.awarding.lottery.result.types.phone' => 'phone', 'projectdetails.pages.compensation.awarding.lottery.result.types.local' => 'local', 'projectdetails.pages.compensation.awarding.lottery.result.types.resultOther' => 'resultOther'];
    protected const lotteryResultOther = 'resultOther'; // must equal one value in $lotteryTypes
    protected const lotteryDeliverTypes = ['projectdetails.pages.compensation.awarding.lottery.deliverTypes.mail' => 'mail', 'projectdetails.pages.compensation.awarding.lottery.deliverTypes.eMail' => 'eMail', 'projectdetails.pages.compensation.awarding.lottery.deliverTypes.local' => 'local'];
    protected const voucherDeliverTypes = ['projectdetails.pages.compensation.awarding.voucher.deliverTypes.mail' => 'mail', 'projectdetails.pages.compensation.awarding.voucher.deliverTypes.eMail' => 'eMail'];
    protected const awardingOtherDescription = 'awardingOtherDescription'; // widget name of text field for awarding description of other compensation
    protected const compensationTextNode = 'furtherDescription';
    protected const compensationVoluntaryNode = 'compensationVoluntary';
    protected const compensationVoluntaryTypes = ['amount','inequality','income','loss','compensationVoluntaryOther','no'];
    protected const compensationVoluntaryLoss = 'loss'; // value must equal one value in $compensationVoluntaryTypes
    protected const compensationVoluntaryOther = 'compensationVoluntaryOther'; // value must equal one value in $compensationVoluntaryTypes
    protected const compensationVoluntaryNo = 'no'; // value must equal one value in $compensationVoluntaryTypes
    // texts
    protected const textsNode = 'texts';
    protected const introNode = 'intro';
    protected const introTemplate = 'introTemplate';
    protected const goalsNode = 'goals';
    protected const procedureNode = 'procedure';
    protected const proNode = 'pro';
    protected const proTemplate = 'proTemplate';
    protected const proTemplateText = 'proTemplateText';
    protected const conNode = 'con';
    protected const conTemplate = 'conTemplate';
    protected const findingTextNode = 'findingText';
    protected const findingTemplate = 'findingTextTemplate';
    protected const conflictTextNode = 'conflictText';
    // legal
    protected const legalNode = 'legal';
    protected const apparatusNode = 'apparatus';
    protected const insuranceWayNode = 'insuranceWay';
    protected const legalTypes = ['liability','insurance','apparatus','insuranceWay']; // must equal the values of the preceding variables
    // data privacy
    protected const privacyNotApplicable = 'notApplicable'; // value of an option saying that the question is not applicable
    protected const privacyNode = 'dataPrivacy';
    protected const processingNode = 'processing';
    protected const createNode = 'create';
    protected const createTool = 'tool'; // must equal one value in $createTypes
    protected const createSeparate = 'separate'; // must equal one value in $createTypes
    protected const createSeparateLater = 'separateLater'; // must equal one value in $createTypes
    protected const createTypes = ['projectdetails.pages.dataPrivacy.create.types.tool' => 'tool', 'projectdetails.pages.dataPrivacy.create.types.separate' => 'separate', 'projectdetails.pages.dataPrivacy.create.types.anonymous' => 'anonymous', 'projectdetails.pages.dataPrivacy.create.types.separateLater' => 'separateLater', 'projectdetails.pages.dataPrivacy.create.types.notApplicable' => 'notApplicable'];
    protected const createVerificationNode = 'verification';
    protected const addOwnNode = 'addOwn';
    protected const verificationTypes = ['projectdetails.pages.dataPrivacy.create.verification.types.verified' => 'verified', 'projectdetails.pages.dataPrivacy.create.verification.types.unverified' => 'unverified'];
    protected const confirmIntroNode = 'confirmIntro'; // confirm that introduction has been read, also used for data reuse
    protected const responsibilityNode = 'responsibility';
    protected const responsibilityTypes = ['projectdetails.pages.dataPrivacy.responsibility.types.onlyOwn' => 'onlyOwn', 'projectdetails.pages.dataPrivacy.responsibility.types.onlyOther' => 'onlyOther', 'projectdetails.pages.dataPrivacy.responsibility.types.multiple' => 'multiple', 'projectdetails.pages.dataPrivacy.responsibility.types.private' => 'private', 'projectdetails.pages.dataPrivacy.responsibility.types.notApplicable' => 'notApplicable'];
    protected const responsibilityNotOwn = ['onlyOther','multiple','private']; // values must equal the values in $responsibilityTypes
    protected const responsibilityPrivate = ['projectdetails.pages.dataPrivacy.responsibility.types.private' => 'private']; // must equal one element in $responsibilityTypes
    protected const responsibilityOnlyOwn = 'onlyOwn'; // must equal one value in $responsibilityTypes
    protected const responsibilityOtherOther = 'onlyOther'; // must equal one value in $responsibilityTypes
    protected const responsibilityMultiple = 'multiple'; // must equal one value in $responsibilityTypes
    protected const transferOutsideNode = 'transferOutside';
    protected const transferOutsideTypes = ['projectdetails.pages.dataPrivacy.transferOutside.types.yes' => 'yes', 'projectdetails.pages.dataPrivacy.transferOutside.types.no' => 'no', 'projectdetails.pages.dataPrivacy.transferOutside.types.notApplicable' => 'notApplicable'];
    protected const transferOutsideNo = 'no'; // must equal one value in $transferOutsideTypes
    protected const dataOnlineNode = 'dataOnline'; // question whether ip-addresses are collected
    protected const dataOnlineTypes = ['projectdetails.pages.dataPrivacy.dataOnline.types.ipTechnical' => 'ipTechnical', 'projectdetails.pages.dataPrivacy.dataOnline.types.ipResearch' => 'ipResearch', 'projectdetails.pages.dataPrivacy.dataOnline.types.ipNo' => 'ipNo'];
    protected const dataOnlineTechnical = 'ipTechnical'; // must equal one value in $dataOnlineTypes
    protected const dataOnlineResearch = 'ipResearch'; // must equal one value in $dataOnlineTypes
    protected const dataOnlinePersonal = ['ipTechnical','ipResearch']; // must equal the values of the preceding variables
    protected const dataOnlineProcessingNode = 'dataOnlineProcessing';
    protected const dataOnlineProcessingTypes = ['projectdetails.pages.dataPrivacy.dataOnlineProcessing.types.separate' => 'separate', 'projectdetails.pages.dataPrivacy.dataOnlineProcessing.types.linked' => 'linked', 'projectdetails.pages.dataPrivacy.dataOnlineProcessing.types.research' => 'research'];
    protected const dataOnlineProcessingLinked = 'linked'; // must equal one value in $dataOnlineProcessingTypes
    protected const dataOnlineProcessingResearch = 'research'; // must equal one value in $dataOnlineProcessingTypes
    protected const dataPersonalNode = 'dataPersonal'; // question whether research data are personal
    protected const dataPersonalTypes = ['projectdetails.pages.dataPrivacy.dataPersonal.types.personal' => 'personal', 'projectdetails.pages.dataPrivacy.dataPersonal.types.personalMaybe' => 'personalMaybe', 'projectdetails.pages.dataPrivacy.dataPersonal.types.personalNo' => 'personalNo'];
    protected const dataPersonalMaybe = 'personalMaybe'; // must equal one value in $dataPersonalTypes
    protected const dataPersonalNo = 'personalNo'; // must equal one value in $dataPersonalTypes
    protected const dataPersonal = ['personal','personalMaybe']; // values must equal the values in $dataPersonalTypes
    protected const markingNode = 'marking'; // how the research data are marked
    protected const markingTypes = ['projectdetails.pages.dataPrivacy.marking.types.consecutive' => 'consecutive', 'projectdetails.pages.dataPrivacy.marking.types.external' => 'external', 'projectdetails.pages.dataPrivacy.marking.types.internal' => 'internal', 'projectdetails.pages.dataPrivacy.marking.types.name' => 'name', 'projectdetails.pages.dataPrivacy.marking.types.no' => 'no', 'projectdetails.pages.dataPrivacy.marking.types.other' => 'other']; // values must equal the values of the following variables
    protected const markingValues = ['consecutive','external','internal','name'];
    protected const markingConsecutive = 'consecutive';
    protected const markingExternal = 'external';
    protected const markingInternal = 'internal';
    protected const markingName = 'name';
    protected const markingNo = 'no';
    protected const markingOther = 'other';
    protected const internalTypes = ['projectdetails.pages.dataPrivacy.marking.internal.types.pattern' => 'pattern', 'projectdetails.pages.dataPrivacy.marking.internal.types.own' => 'own', 'projectdetails.pages.dataPrivacy.marking.internal.types.contributors' => 'contributors'];
    protected const markingSubTypes = ['external' => ['projectdetails.pages.dataPrivacy.marking.external.types.anonymous' => 'anonymous', 'projectdetails.pages.dataPrivacy.marking.external.types.list' => 'list', 'projectdetails.pages.dataPrivacy.marking.external.types.generation' => 'generation'], 'pattern' => ['projectdetails.pages.dataPrivacy.marking.internal.pattern.types.anonymous' => 'anonymous', 'projectdetails.pages.dataPrivacy.marking.internal.pattern.types.generation' => 'generation', 'projectdetails.pages.dataPrivacy.marking.internal.pattern.types.list' => 'list'], 'own' => ['projectdetails.pages.dataPrivacy.marking.internal.own.types.anonymous' => 'anonymous', 'projectdetails.pages.dataPrivacy.marking.internal.own.types.list' => 'list'], 'contributors' => ['projectdetails.pages.dataPrivacy.marking.internal.contributors.types.anonymous' => 'anonymous', 'projectdetails.pages.dataPrivacy.marking.internal.contributors.types.list' => 'list', 'projectdetails.pages.dataPrivacy.marking.internal.contributors.types.marking' => 'marking', 'projectdetails.pages.dataPrivacy.marking.internal.contributors.types.generation' => 'generation']]; // one subarray for external, three subarrays for internal
    protected const markingDataResearchTypes = ['list','generation']; // must equal the values in sub-arrays of $markingSubTypes.
    protected const markingList = 'list'; // must equal one value in sub-arrays of $markingSubTypes
    protected const generation = 'generation'; // node name, must also equal one value in sub-arrays of $markingSubTypes
    protected const codePersonal = 'codePersonal'; // node name, must also equal one value in sub-array of $markingSubTypes
    protected const markingFurtherNode = 'markingFurther';
    protected const markingSuffix = 'Second'; // suffix for marking widgets that are created twice
    protected const listNode = 'list';
    protected const listTypes = ['name','eMail','studentNumber','token','sona','prolific','listIP','listOther'];
    protected const listOther = 'listOther'; // must equal one value in $listTypes
    protected const dataResearchNode = 'dataResearch';
    protected const dataResearchTypesAll = ['demographic','observation','survey','photo','video','audio','instrumental','ip','dataResearchOther','ethnic','political','union','sexual','brainStructure','biometric','health','genetic','bloodSample','saliva','hair','dataResearchSpecialOther'];
    protected const dataResearchTypes = ['demographic','observation','survey','photo','video','audio','instrumental','ip','dataResearchOther']; // must equal the values in $dataResearchTypesAll
    protected const dataSpecialTypes = ['ethnic','political','union','sexual','brainStructure','biometric','health','genetic','bloodSample','saliva','hair','dataResearchSpecialOther']; // must equal the values in $dataResearchTypesAll
    protected const dataResearchTextFieldsAll = ['demographic','observation','survey','instrumental','dataResearchOther','biometric','health','dataResearchSpecialOther']; // options which need further description. Values must equal the values in $dataResearchTypes
    protected const dataResearchTextFields = ['demographic','observation','survey','instrumental','dataResearchOther']; // must equal the values in $dataResearchTextFieldsAll
    protected const dataSpecialTextFields = ['biometric','health','dataResearchSpecialOther']; // must equal the values in $dataResearchTextFieldsAll
    protected const dataResearchSpecialOther = 'dataResearchSpecialOther'; // must equal one value in $dataResearchTypes
    protected const anonymizationNode = 'anonymization';
    protected const anonymizationTypes = ['grouping','convert','delete','alienate','preprocess','anonymizationOther','anonymizationNo'];
    protected const anonymizationOther = 'anonymizationOther'; // must equal one value in $anonymizationTypes
    protected const anonymizationNo = 'anonymizationNo'; // must equal one value in $anoymizationTypes
    protected const storageNode = 'storage';
    protected const storageTypes = ['projectdetails.pages.dataPrivacy.storage.types.delete' => 'delete', 'projectdetails.pages.dataPrivacy.storage.types.keep' => 'keep']; // values must equal the values of the following two variables
    protected const storageDelete = 'delete';
    protected const personalKeepNode = 'personalKeep';
    protected const personalKeepTypes = ['documentation','reuse','teaching','demonstration'];
    protected const personalKeepReuse = 'reuse'; // must equal one value in $personalKeepTypes
    protected const personalKeepTeaching = 'teaching'; // must equal one value in $personalKeepTypes
    protected const personalKeepDemonstration = 'demonstration'; // must equal one value in $personalKeepTypes
    protected const personalKeepConsentNode = 'personalKeepConsent';
    protected const personalKeepConsentTypes = ['projectdetails.pages.dataPrivacy.personalKeepConsent.types.obligatory' => 'obligatory', 'projectdetails.pages.dataPrivacy.personalKeepConsent.types.optional' => 'optional'];
    protected const purposeResearchNode = 'purposeResearch';
    protected const purposeResearchTypes = ['purposeNo','compensation','relatable','contact','technical'];
    protected const purposeRelatable = 'relatable'; // must equal one value in $purposeResearchTypes
    protected const purposeTechnical = 'technical'; // must equal one value in $purposeResearchTypes
    protected const purposeNo = 'purposeNo'; // must equal one value in $purposeResearchTypes
    protected const purposeFurtherNode = 'purposeFurther';
    protected const purposeFurtherTypes = ['purposeNo','compensation','contact','contactResult','technical']; // values (except contactResult) must equal the values in $purposeResearchTypes
    protected const allPurposeTypes = ['compensation','relatable','contact','contactResult','technical']; // $purposeResearchTypes and $purposeFurtherTypes merged, but without 'no purpose'. Separate variable to keep order of sub-questions
    protected const purposeCompensation = 'compensation'; // must equal one value in $purposeResearchTypes or $purposeFurtherTypes
    protected const relatableNode = 'relatableSub';
    protected const relatableTypes = ['relatableContactResult','relatableFeedback','relatableDeletion','relatableLinking'];
    protected const purposeDataNode = 'purposeData';
    protected const purposeDataTypes = ['name','eMail','phone','address','studentNumber','token','sona','prolific','iban','purposeDataOther'];
    protected const purposeDataOther = 'purposeDataOther'; // must equal one value in $purposeDataTypes
    protected const markingRemoveNode = 'markingRemove';
    protected const markingRemoveTypes = ['projectdetails.pages.dataPrivacy.markingRemove.types.markingRemoveImmediately' => 'markingRemoveImmediately', 'projectdetails.pages.dataPrivacy.markingRemove.types.markingRemoveLater' => 'markingRemoveLater'];
    protected const markingRemoveLater = 'markingRemoveLater'; // must equal one value in $markingRemoveTypes
    protected const laterDescription = 'laterDescription';
    protected const markingRemoveMiddleNode = 'middle';
    protected const markingRemoveMiddleTypes = ['middleList','middleCodeChange','middleCodeRemove','middleName'];
    protected const personalRemoveNode = 'personalRemove';
    protected const personalRemoveTypes = ['projectdetails.pages.dataPrivacy.personalRemove.types.immediately' => 'immediately', 'projectdetails.pages.dataPrivacy.personalRemove.types.keep' => 'keep', 'projectdetails.pages.dataPrivacy.personalRemove.types.keepFurther' => 'keepFurther'];
    protected const personalRemoveImmediately = 'immediately'; // must equal one value in $personalRemoveTypes
    protected const personalRemoveKeep = 'keep'; // must equal one value in $personalRemoveTypes
    protected const keepDescription = 'keepDescription';
    protected const accessNode = 'access';
    protected const accessTypes = ['contributors','contributorsPart','institution','contributorsOther','accessExternal','dataService'];
    protected const accessContributorsOther = 'contributorsOther'; // must equal one value in $accessTypes
    protected const accessOthers = ['contributorsPart','institution']; // values must equal the values of $accessTypes
    protected const accessOrderProcessing = ['contributorsOther','accessExternal','dataService']; // values must equal the values of $accessTypes. Access types for which order processing is asked
    protected const orderProcessingNode = 'orderProcessing';
    protected const orderProcessingKnownNode = 'orderProcessingKnown';
    protected const orderProcessingKnownTypes = ['projectdetails.pages.dataPrivacy.orderProcessingKnown.types.knownYes' => 'knownYes','projectdetails.pages.dataPrivacy.orderProcessingKnown.types.knownPart' => 'knownPart', 'projectdetails.pages.dataPrivacy.orderProcessingKnown.types.knownNo' => 'knownNo'];
    protected const orderProcessingYesTypes = ['knownYes','knownPart']; // value must equal the values in $orderProcessingKnownTypes
    protected const orderProcessingDescriptionNode = 'orderProcessingDescription';
    protected const orderProcessingKnownTexts = ['orderProcessingStart','orderProcessingMiddle','orderProcessingEnd'];
    protected const codeCompensationNode = 'codeCompensation';
    protected const codeCompensationTypes = ['projectdetails.pages.dataPrivacy.codeCompensation.types.codeExternal' => 'codeExternal', 'projectdetails.pages.dataPrivacy.codeCompensation.types.codeInternal' => 'codeInternal'];
    protected const codeCompensationExternal = 'codeExternal'; // must equal one value in $codeCompensationTypes
    protected const codeCompensationInternal = 'codeInternal'; // must equal one value in $codeCompensationTypes
    protected const codeCompensationInternalTypes = ['projectdetails.pages.dataPrivacy.codeCompensation.codeInternal.types.pattern' => 'pattern', 'projectdetails.pages.dataPrivacy.codeCompensation.codeInternal.types.own' => 'own', 'projectdetails.pages.dataPrivacy.codeCompensation.codeInternal.types.contributors' => 'contributors'];
    protected const codeCompensationSubTypes = ['external' => ['projectdetails.pages.dataPrivacy.codeCompensation.codeExternal.types.anonymous' => 'anonymous', 'projectdetails.pages.dataPrivacy.codeCompensation.codeExternal.types.generation' => 'generation'], 'pattern' => ['projectdetails.pages.dataPrivacy.codeCompensation.codeInternal.pattern.types.anonymous' => 'anonymous', 'projectdetails.pages.dataPrivacy.codeCompensation.codeInternal.pattern.types.generation' => 'generation'], 'contributors' => ['projectdetails.pages.dataPrivacy.codeCompensation.codeInternal.contributors.types.anonymous' => 'anonymous', 'projectdetails.pages.dataPrivacy.codeCompensation.codeInternal.contributors.types.generation' => 'generation']]; // one subarray for external, two subarrays for internal
    protected const codeCompensationKeys = ['external','pattern','contributors']; // must equal the keys in $codeCompensationSubTypes and the values in $codeCompensationInternalTypes
    protected const codeCompensationPersonal = 'codePersonal'; // node name
    protected const processingFurtherNode = 'processingFurther';
    protected const purposeNode = 'purpose';
    // data reuse
    protected const dataReuseNode = 'dataReuse'; // used for page and for question on page
    protected const disseminationNode = 'dissemination';
    protected const disseminationTypes = ['journal','conference','scientific','report','meeting','thesis','disseminationOther'];
    protected const disseminationThesis = 'thesis'; // must equal one value in $disseminationTypes
    protected const disseminationOther = 'disseminationOther'; // must equal one value in $disseminationTypes
    protected const dataReuseTypes = ['tool' => ['projectdetails.pages.dataReuse.dataReuse.types.yes' => 'yes', 'projectdetails.pages.dataReuse.dataReuse.types.no' => 'no'], 'noTool' => ['projectdetails.pages.dataReuse.dataReuse.types.anonymous' => 'anonymous', 'projectdetails.pages.dataReuse.dataReuse.types.anonymized' => 'anonymized', 'projectdetails.pages.dataReuse.dataReuse.types.personal' => 'personal', 'projectdetails.pages.dataReuse.dataReuse.types.no' => 'no']]; // one element if privacy document should/can be created by the tool and one if not
    protected const dataReuseTypesYes = ['yes','anonymous','anonymized','personal']; // all 'yes' options for data reuse. Values must equal the values of sub-arrays of $dataReuseTypes
    protected const dataReuseHowNode = 'dataReuseHow';
    protected const dataReuseHowTypes = ['projectdetails.pages.dataReuse.dataReuseHow.types.class0' => 'class0', 'projectdetails.pages.dataReuse.dataReuseHow.types.class1' => 'class1', 'projectdetails.pages.dataReuse.dataReuseHow.types.class2' => 'class2', 'projectdetails.pages.dataReuse.dataReuseHow.types.class3' => 'class3', 'projectdetails.pages.dataReuse.dataReuseHow.types.own' => 'own'];
    protected const dataReuseHowOwn = ['projectdetails.pages.dataReuse.dataReuseHow.types.own' => 'own']; // must equal one entry in $dataReuseHowTypes
    protected const dataReuseSelfNode = 'dataReuseSelf';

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
     * @param array $groups array containing the information of the groups page
     * @return bool true if voluntary ensure may be asked, false otherwise
     */
    protected function getVoluntaryEnsure(array $groups): bool
    {
        $examined = $groups[self::examinedPeopleNode];
        $recruitment = $groups[self::recruitment];
        return $examined!=='' && array_intersect($this->flattenArray($examined),self::dependentTypes)!==[] || $recruitment!=='' && array_key_exists(self::recruitmentTherapy,$recruitment);
    }

    /** Checks whether a custom pdf for document translation needs to be added.
     * @param array $informationArray array containing the information of the information page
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
