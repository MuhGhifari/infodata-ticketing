<?php

namespace App\Enums;

enum TicketEventKind: string
{
    case Created = 'created';
    case Note = 'note';
    case StatusChanged = 'status_changed';
    case Assigned = 'assigned';
    case FieldChanged = 'field_changed';
    case StepDone = 'step_done';
    case StepUndone = 'step_undone';
    case StepAdded = 'step_added';
    case StepRemoved = 'step_removed';
    case StepRenamed = 'step_renamed';
}
