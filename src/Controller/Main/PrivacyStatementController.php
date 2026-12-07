<?php

namespace App\Controller\Main;

use App\Abstract\ControllerAbstract;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PrivacyStatementController extends ControllerAbstract
{
    #[Route('privacyStatement', name: 'privacyStatement')]
    public function showPrivacyStatement(Request $request): Response
    {
        return $this->render('Main/privacyStatement.html.twig', [self::pageTitle => 'privacyStatement', self::committeeParams => [self::committeeType => $this->getCommitteeType($request->getSession())], 'isUpdateTime' => $this->getUpdateTimeString()]);
    }
}