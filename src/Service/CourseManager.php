<?php

namespace App\Service;

class CourseManager
{
    public function getWelcomeMessage(string $title): string
    {
        return 'Bienvenue dans la formation : ' . $title;
    }
}
