<div class="dis-app-page dis-workspace-page dis-graph-page">
    <header class="dis-app-header dis-workspace-header">
        <div>
            <p class="dis-eyebrow">ทีม DIS / Knowledge graph</p>
            <h1>กราฟความรู้</h1>
            <p class="dis-lede">สำรวจความสัมพันธ์ระหว่างเคส บทความ แท็กคำสำคัญ และประเภทคำถาม</p>
        </div>
        <a class="dis-secondary-button" href="{{ route('home') }}">กลับหน้าหลัก</a>
    </header>

    <section class="dis-graph-panel" aria-labelledby="knowledge-graph-heading">
        <div class="dis-graph-toolbar">
            <div>
                <p class="dis-eyebrow">Interactive knowledge graph</p>
                <h2 id="knowledge-graph-heading">แผนภาพความเชื่อมโยง</h2>
                <p class="dis-field-note">กด Node แท็กหรือประเภทเพื่อเน้นรายการที่เกี่ยวข้อง กด Node เคสหรือบทความเพื่อเปิดรายละเอียด</p>
            </div>
            <div class="dis-graph-actions">
                <button class="dis-secondary-button" type="button" data-graph-reset>รีเซ็ตมุมมอง</button>
                <button class="dis-secondary-button" type="button" data-graph-clear>ล้างการเน้น</button>
            </div>
        </div>
        <div class="dis-graph-legend" aria-label="คำอธิบายชนิด Node">
            <span><i class="dis-graph-legend-dot is-case"></i>เคส</span>
            <span><i class="dis-graph-legend-dot is-article"></i>บทความ</span>
            <span><i class="dis-graph-legend-dot is-tag"></i>แท็ก</span>
            <span><i class="dis-graph-legend-dot is-question-type"></i>ประเภทคำถาม</span>
        </div>
        <div class="dis-graph-canvas" data-dis-knowledge-graph wire:ignore>
            <svg viewBox="0 0 {{ $graph['width'] }} {{ $graph['height'] }}" width="{{ $graph['width'] }}" height="{{ $graph['height'] }}" role="application" aria-label="แผนภาพ Interactive Knowledge Graph" data-graph-svg>
                <g data-graph-viewport>
                    <g data-graph-edges aria-hidden="true">
                        @php($nodesById = collect($graph['nodes'])->keyBy('id'))
                        @foreach ($graph['edges'] as $edge)
                            @php($source = $nodesById->get($edge['source']))
                            @php($target = $nodesById->get($edge['target']))
                            @if ($source && $target)
                                <line data-graph-edge data-source="{{ $edge['source'] }}" data-target="{{ $edge['target'] }}" x1="{{ $source['x'] }}" y1="{{ $source['y'] }}" x2="{{ $target['x'] }}" y2="{{ $target['y'] }}" />
                            @endif
                        @endforeach
                    </g>
                    <g data-graph-nodes>
                        @foreach ($graph['nodes'] as $node)
                            <g class="dis-graph-node is-{{ $node['type'] }}" data-graph-node data-node-id="{{ $node['id'] }}" data-node-type="{{ $node['type'] }}" data-node-href="{{ $node['href'] ?? '' }}" transform="translate({{ $node['x'] }} {{ $node['y'] }})" tabindex="0" role="button" aria-label="{{ $node['label'] }}{{ $node['href'] ? ' เปิดรายละเอียด' : '' }}" @if (! $node['href']) aria-pressed="false" @endif>
                                <circle r="22" />
                                <text y="42" text-anchor="middle">{{ \Illuminate\Support\Str::limit($node['label'], 24) }}</text>
                            </g>
                        @endforeach
                    </g>
                </g>
            </svg>
        </div>
        @if (count($graph['nodes']) === 0)
            <p class="dis-empty-state">ยังไม่มีเคสหรือบทความที่มีข้อมูลสำหรับกราฟ</p>
        @endif
        <p class="dis-field-note dis-graph-hint">ใช้เมาส์ลาก Node หรือกด Tab เพื่อเลือก Node · ใช้ล้อเมาส์เพื่อซูม</p>
    </section>
</div>

@script
<script>
    window.DisKnowledgeGraph?.mount($wire.$el);
</script>
@endscript
