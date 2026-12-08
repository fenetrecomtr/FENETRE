<x-ui.tracker label="Service Status, Last Three Days" summary="One disruption in this period." start="3 days ago" end="Today" legend :days="[
    ['state' => 'operational', 'label' => 'Monday: operational'],
    ['state' => 'degraded', 'label' => 'Tuesday: degraded'],
    ['state' => 'operational', 'label' => 'Wednesday: operational'],
]" />
