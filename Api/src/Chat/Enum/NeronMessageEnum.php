<?php

declare(strict_types=1);

namespace Mush\Chat\Enum;

class NeronMessageEnum
{
    public const PLAYER_ENTER_CHAT = 'player_enter_chat';
    public const PLAYER_LEAVE_CHAT = 'player_leave_chat';
    public const PLAYER_LEAVE_CHAT_DEATH = 'player_leave_chat_death';
    public const PLAYER_LEAVE_CHAT_MUTATED = 'player_leave_chat_mutated';
    public const PLAYER_LEAVE_CHAT_TALKY = 'player_leave_chat_talky';
    public const PLAYER_LEAVE_CHAT_LOST = 'player_leave_chat_lost';

    public const ACTIVATE_DMZ = 'activate_dmz';
    public const AUTOMATIC_SPRINKLERS = 'automatic_sprinklers';
    public const BROKEN_EQUIPMENT = 'broken_equipment';
    public const BROKEN_FUEL = 'broken_fuel';
    public const BROKEN_OXYGEN = 'broken_oxygen';
    public const CHANGE_HEADING = 'change_heading';
    public const DEACTIVATE_DMZ = 'deactivate_dmz';
    public const DISMANTLED_SHOWER = 'dismantled_shower';
    public const HEADING_ACCIDENT = 'heading_accident';
    public const HUNTER_ARRIVAL = 'hunter_arrival';
    public const LEAVE_ORBIT = 'leave_orbit';
    public const LOST_SIGNAL = 'lost_signal';
    public const LOST_SIGNAL_OVEN = 'lost_signal_oven';
    public const MERCHANT_ARRIVAL = 'merchant_arrival';
    public const MERCHANT_EXCHANGE = 'merchant_exchange';
    public const MERCHANT_LEAVE = 'merchant_leave';
    public const NERON_DEPRESSION = 'neron_depression';
    public const NEW_FIRE = 'new_fire';
    public const PLANT_DISEASE = 'plant_disease';
    public const NEW_PROJECT = 'new_project';
    public const NO_SHOWER = 'no_shower';
    public const OXYGENATED_DUCTS = 'oxygenated_ducts';
    public const PATCHING_UP = 'patching_up';
    public const PLAYER_DEATH = 'player_death';
    public const ASPHYXIA_DEATH = 'asphyxia_death';
    public const RALUCA_DEATH = 'raluca_death';
    public const JANICE_DEATH = 'janice_death';
    public const REBEL_SIGNAL = 'rebel_signal';
    public const REPAIRED_PILGRED = 'repaired_pilgred';
    public const REPORT_EQUIPMENT = 'report_equipment';
    public const REPORT_FIRE = 'report_fire';
    public const RESTART_GRAVITY = 'restart_gravity';
    public const SCHRODINGER_DEATH = 'schrodinger_death';
    public const SHIELD_BREACH = 'shield_breach';
    public const SOL_CONTACT = 'sol_contact';
    public const START_GAME = 'start_game';
    public const TITLE_ATTRIBUTION = 'title_attribution';
    public const TRAVEL_ARRIVAL = 'travel_arrival';
    public const TRAVEL_BROKEN = 'travel_broken';
    public const TRAVEL_DEFAULT = 'travel_default';
    public const TRAVEL_PLANET = 'travel_planet';
    public const VENTING_MUSH = 'venting_mush';
    public const CYCLE_FAILURES = 'cycle_failures';
    public const ANNIVERSARY_BEGIN = 'anniversary_begin';
    public const HALLOWEEN_BEGIN = 'halloween_begin';
    public const APRIL_FOOLS_BEGIN = 'april_fools_begin';
    public const COMMAND_REFUSED = 'command_refused';
    public const TRAVEL_TO_EVENT_PLANET = 'travel_to_event_planet';
}
