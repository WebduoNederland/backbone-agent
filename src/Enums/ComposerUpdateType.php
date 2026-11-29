<?php

namespace WebduoNederland\BackboneAgent\Enums;

enum ComposerUpdateType: string
{
    case Major = 'major';
    case Minor = 'minor';
    case Patch = 'patch';
}
