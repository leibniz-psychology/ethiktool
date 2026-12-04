<?php

namespace App\Controller;

use App\Abstract\ControllerAbstract;
use App\Classes\CheckDocClass;
use App\Traits\AppData\AppDataTrait;
use App\Traits\Projectdetails\ProjectdetailsTrait;
use Exception;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class NavigationController extends ControllerAbstract
{
    use AppDataTrait; // for project title
    use ProjectdetailsTrait; // for route parameter

    /** @throws Exception if the document check fails */
    public function showNavigation(Request $request): Response
    {
        $windows = [self::appDataNodeName => '', self::contributorsNodeName => '', self::projectdetailsNodeName => ''];
        $session = $request->getSession();
        $hasDoc = $session->has(self::docName);
        $appNode = $hasDoc ? $this->getXMLfromSession($session) : '';
        if ($hasDoc) { // application is open
            // application data
            $windows[self::appDataNodeName] = [$this->setSubMenu(self::appDataNodeName,$request,cutName: false)];
            // contributors
            $windows[self::contributorsNodeName] = [self::label => 'app_contributors', self::error => CheckDocClass::getDocumentCheck($request,$this->translator,'contributors')];
            // project details
            $projectDetailsArray = [];
            foreach ($this->addZeroIndex($this->xmlToArray($appNode->{self::projectdetailsNodeName})[self::studyNode]) as $studyIndex => $study) {
                foreach ($this->addZeroIndex($study[self::groupNode]) as $groupIndex => $group) {
                    foreach (array_keys($this->addZeroIndex($group[self::measureTimePointNode])) as $measureIndex) {
                        $projectDetailsArray[] = array_merge($this->setSubMenu(self::projectdetailsNodeName,$request,$studyIndex,$groupIndex,$measureIndex,isOverview: true),[self::subPages => $this->setSubMenu(self::projectdetailsNodeName,$request,$studyIndex,$groupIndex,$measureIndex)]);
                    }
                }
            }
            $windows[self::projectdetailsNodeName] = [[self::label => $this->translateString('pages.projectdetails.title'), self::route => 'app_landing', self::subPages => $projectDetailsArray, self::error => CheckDocClass::getDocumentCheck($request,$this->translator,self::projectdetailsNodeName)]];
        } else {
            foreach (array_keys($windows) as $page) {
                $isNotContributors = $page!==self::contributorsNodeName;
                $windows[$page] = [[self::label => $this->translateString('pages.'.lcfirst($page).($isNotContributors ? '.title' : '.contributors')), self::route => '']];
            }
        }
        if (is_null($session->get(self::language))) {
            $session->set(self::language,\Locale::getDefault());
        }
        $activeRoute = $this->getRoute($request);
        $isLanding = $activeRoute==='app_landing';
        $routeParams = $isLanding ? $session->get(self::landing) : $this->getRouteParams($request);
        $activeLevels = [];
        foreach (array_intersect_key($routeParams,[self::studyID => '', self::groupID => '', self::measureID => '']) as $level => $id) {
            $activeLevels[$level] = (int)($id);
        }
        if (array_key_exists(self::informationNode,$routeParams)) {
            $activeRoute = 'app_'.$routeParams[self::informationNode];
        }
        if ($isLanding) { // if landing of application data or projectdetails: 'app_landingAppData' or 'app_landingProjectdetails'. If overview of one measure time point: 'app_landingProjectdetailsSub'
            $activeRoute .= $routeParams['page'].(array_key_exists(self::studyID,$routeParams) ? 'Sub' : '');
        }
        $activeIndex = array_search($activeRoute,self::routeOrder,true);
        $coreDataNode = $hasDoc ? $appNode->{self::appDataNodeName}->{self::coreDataNode} : '';
        return $this->render('_navigationSidebar.html.twig',
            ['content' => [self::fileName => ['title' => $this->translateString('multiple.filename').':', 'titleValue' => $hasDoc ? $session->get(self::fileName) : ''],
                           self::projectTitle => ['title' => $this->translateString('coreData.projectTitle').':', 'titleValue' => $hasDoc ? ((string) $coreDataNode->{self::projectTitle}) : '']],
             'windows' => $windows,
             'activeRoute' => $activeRoute,
             'routeParams' => $activeLevels,
             'isMultiple' => $hasDoc && $this->getMultiStudyGroupMeasure($appNode),
             'isComplete' => $hasDoc && $this->getErrors($request,returnCheck: true) && $this->getStudentAllowed($this->getCommitteeType($session),$this->xmlToArray($coreDataNode),false),
             'anyError' => $this->checkAnyError($windows),
             'isActiveProjectdetails' => in_array($routeParams['page'] ?? '',['',self::projectdetailsNodeName]) && $activeIndex>-1 && $activeIndex>array_search('app_landing',self::routeOrder,true)]);
    }

    /** Checks if a key 'errors' exists in the given array or any sub-array.
     * @param array|string $windows array to be checked
     * @return bool true if an 'error' key exists and is true, false otherwise
     */
    private function checkAnyError(array|string $windows): bool
    {
        if (!is_array($windows)) {
            return false;
        }
        if (array_key_exists(self::error,$windows)) {
            return $windows[self::error] ?: (array_key_exists(self::subPages, $windows) && $this->checkAnyError($windows[self::subPages]));
        }
        foreach ($windows as $page) {
            if ($this->checkAnyError($page)) {
                return true;
            }
        }
        return false;
    }
}
