<?php

namespace App\Controller\Projectdetails;

use App\Abstract\ControllerAbstract;
use App\Form\Projectdetails\DataReuseType;
use App\Traits\Projectdetails\ProjectdetailsTrait;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DataReuseController extends ControllerAbstract
{
    use ProjectdetailsTrait;

    #[Route(self::routePrefix.self::dataReuseNode,self::dataReuseNode)]
    public function showDataReuse(Request $request): Response
    {
        $routeParams = $this->getRouteParams($request);
        $measure = $this->getMeasureTimePointNode($request);
        if ($this->checkInactivePage($measure,self::dataReuseNode)) { // page was opened before a proposal was created/loaded, a non-existent study / group / measure time point was opened, or the current measure time point is reanalysis
            return $this->redirectToRoute('app_main');
        }
        $translationPrefix = 'projectdetails.pages.'.self::dataReuseNode.'.';
        $dataReuseHowPrefix = $translationPrefix.self::dataReuseHowNode.'.';
        // check data privacy
        $parameters = $this->getPrivacyReuse($this->xmlToArray($measure->{self::privacyNode}[0]));
        $personal = $parameters['personal'];
        $isPurposeReuse = $parameters['isPurposeReuse'];
        if ($personal==='missing') {
            $parameters[self::dataReuseNode] = 'noTool';
        }
        // data reuse how icons
        $dataReuseHowIconArray = [];
        $tempPrefix = $dataReuseHowPrefix.'hints.';
        foreach ($this->prefixArray(['0','1','2','3'],'class') as $type) {
            $dataReuseHowIconArray[self::dataReuseHowNode.$type] = $tempPrefix.$type;
        }

        $dataReuseTitle = $translationPrefix.self::dataReuseNode.'.title';
        $dataReuseHowTitle = $dataReuseHowPrefix.'title';
        $personalParamKeep = ['personal' => 'keep'];
        return $this->createFormAndHandleSubmit(DataReuseType::class, $request,[self::dataReuseNode],
            ['disseminationTypes' => self::disseminationTypes,
             'disseminationWoThesis' => array_values(array_diff(self::disseminationTypes,[self::disseminationThesis])),
             'dataReuseHowHeading' => ['' => $this->translateString($dataReuseHowTitle,$parameters), self::personalKeepReuse => $this->translateString($dataReuseHowTitle,$personalParamKeep)],
             'dataReuseHint' => $personal!=='missing' ? $this->translateString($translationPrefix.($isPurposeReuse ? self::dataReuseHowNode.'.hint' : self::dataReuseNode.'.hint.'.$personal),['routeIDs' => $this->createRouteIDs([self::studyNode => $routeParams[self::studyID], self::groupNode => $routeParams[self::groupID], self::measureTimePointNode => $routeParams[self::measureID]])]) : '',
             'dataReuseHowIconArray' => $dataReuseHowIconArray,
             'isPurposeReuse' => $isPurposeReuse,
             'personal' => $personal,],
            [self::dummyParams => array_merge($parameters,['dataReuseHeading' => ['' => $this->translateString($dataReuseTitle,$parameters), self::personalKeepReuse => $this->translateString($dataReuseTitle,$personalParamKeep)]])]);
    }
}