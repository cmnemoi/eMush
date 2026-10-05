<?php

declare(strict_types=1);

namespace Mush\Status\Enum;

abstract class DaedalusStatusEnum
{
    public const string ASTRONAVIGATION_NERON_CPU_PRIORITY = 'astronavigation_neron_cpu_priority';
    public const string AUTO_WATERING_KILLED_FIRES = 'auto_watering_killed_fires';
    public const string COMMUNICATIONS_EXPERT = 'communications_expert';
    public const string EXPLORATION_FUEL = 'exploration_fuel';
    public const string EXPLORATION_OXYGEN = 'exploration_oxygen';
    public const string FOLLOWING_HUNTERS = 'following_hunters';
    public const string IN_ORBIT = 'in_orbit';
    public const string MUSH_GENOME_DISK_FOUND = 'mush_genome_disk_found';
    public const string NERON_DEPRESSION = 'neron_depression_at_cycle_change';
    public const string NO_GRAVITY = 'no_gravity';
    public const string NO_GRAVITY_REPAIRED = 'no_gravity_repaired';
    public const string TRAVELING = 'traveling';
    public const string ZE_LIST_HAS_BEEN_PRINTED = 'ze_list_has_been_printed';
    public const string EDEN_COMPUTED = 'eden_computed';
    public const string LINK_WITH_SOL_ESTABLISHED_ONCE = 'link_with_sol_established_once';
    public const string REBEL_BASE_CONTACT_DURATION = 'rebel_base_contact_duration';
    public const string GHOST_SAMPLE = 'ghost_sample';
    public const string GHOST_CHUN = 'ghost_chun';
    public const string FIRST_STARMAP_FRAGMENT = 'first_starmap_fragment';
    public const string REMOVED_COMPLETELY_REVEALED_PLANETS = 'removed_completely_revealed_planets';
    public const string DISEASE_INCIDENT_COOLDOWN = 'disease_incident_cooldown';

    // summer event status
    public const string PLANET_IMPOSSIBLE_TO_SCAN = 'planet_impossible_to_scan';
    public const string IN_ORBIT_OF_EVENT_PLANET = 'in_orbit_of_event_planet';
    public const string CAN_MOVE_TO_EVENT_PLANET = 'can_move_to_event_planet';
    public const string REACTOR_UPGRADED = 'reactor_upgraded';
    public const string TREASURE_SECTOR = 'treasure_sector';
}
