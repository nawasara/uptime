<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 mb-4">
    <x-nawasara-ui::stat-card
        compact
        icon="lucide-activity"
        label="Total Monitor"
        :value="$this->summary['total']"
        color="neutral" />

    <x-nawasara-ui::stat-card
        compact
        icon="lucide-circle-check"
        label="Up"
        :value="$this->summary['up']"
        color="success" />

    <x-nawasara-ui::stat-card
        compact
        icon="lucide-circle-x"
        label="Down"
        :value="$this->summary['down']"
        color="danger" />

    <x-nawasara-ui::stat-card
        compact
        icon="lucide-clock"
        label="Pending"
        :value="$this->summary['pending']"
        color="info" />

    <x-nawasara-ui::stat-card
        compact
        icon="lucide-pause-circle"
        label="Dijeda"
        :value="$this->summary['paused']"
        color="neutral" />
</div>
