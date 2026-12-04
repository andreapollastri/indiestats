<?php

namespace App\Services;

use App\Models\SiteExport;
use App\Support\AnalyticsFilters;
use App\Support\UserAnalyticsRange;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class SiteAnalyticsExcelExportService
{
    public function __construct(
        private SiteAnalyticsExportDataset $dataset
    ) {}

    public function build(SiteExport $export): void
    {
        ini_set('memory_limit', '512M');

        $site = $export->site;
        $user = $export->user;
        if ($site === null || $user === null) {
            throw new \RuntimeException('Export site or user missing.');
        }

        app()->setLocale($user->preferredLocale());

        $query = array_merge($export->filters_payload ?? [], ['range' => $export->range]);
        $request = Request::create('/', 'GET', $query);
        $request->setUserResolver(static fn () => $user);
        $bounds = UserAnalyticsRange::fromRequest($request, $export->range);
        $from = $bounds['from'];
        $to = $bounds['to'];
        $filters = AnalyticsFilters::fromQueryArray($export->filters_payload ?? []);
        $tz = $user->timezone ?? 'UTC';
        $siteId = $site->id;

        $spreadsheet = new Spreadsheet;
        $info = $spreadsheet->getActiveSheet();
        $info->setTitle($this->sheetTitle('Info'));
        $this->fillInfoSheet($info, $site->name, $from->toDateString(), $to->toDateString(), $export->range, $filters);

        $pageTypes = [
            'paths',
            'page_title',
            'utm_source',
            'utm_medium',
            'utm_campaign',
            'utm_term',
            'utm_content',
            'search',
            'source',
            'browser',
            'browser_version',
            'device',
            'os',
            'language',
            'timezone',
            'country',
            'visitor_id',
            'is_bot',
        ];

        $titles = [
            'paths' => __('Pages'),
            'page_title' => __('Page titles'),
            'utm_source' => __('UTM source'),
            'utm_medium' => __('UTM medium'),
            'utm_campaign' => __('UTM campaign'),
            'utm_term' => __('UTM term'),
            'utm_content' => __('UTM content'),
            'search' => __('Search queries'),
            'source' => __('Sources'),
            'browser' => __('Browser'),
            'browser_version' => __('Browser version'),
            'device' => __('Device'),
            'os' => __('Operating system'),
            'language' => __('Browser language'),
            'timezone' => __('Time zone'),
            'country' => __('Country'),
            'visitor_id' => __('Visitor'),
            'is_bot' => __('Visitor type'),
        ];

        foreach ($pageTypes as $type) {
            $data = $this->dataset->pageAggregatedSheet($siteId, $from, $to, $type, $filters);
            $sheet = new Worksheet($spreadsheet, $this->sheetTitle($titles[$type]));
            $spreadsheet->addSheet($sheet);
            $this->fillDataSheet($sheet, $data);
        }

        $out = $this->dataset->outboundSheet($siteId, $from, $to, $filters);
        $sheetOut = new Worksheet($spreadsheet, $this->sheetTitle(__('Outbound links')));
        $spreadsheet->addSheet($sheetOut);
        $this->fillDataSheet($sheetOut, $out);

        $evNames = $this->dataset->eventNamesSheet($siteId, $from, $to, $filters);
        $sheetEv = new Worksheet($spreadsheet, $this->sheetTitle(__('Event names')));
        $spreadsheet->addSheet($sheetEv);
        $this->fillDataSheet($sheetEv, $evNames);

        $evDetail = $this->dataset->trackingEventsSheet($siteId, $from, $to, $filters, $tz);
        $truncated = $evDetail['truncated'] ?? false;
        $evRows = $evDetail['rows'];
        if ($truncated) {
            $evRows = array_merge(
                [[__('NOTE: export limited to the first :count rows.', ['count' => SiteAnalyticsExportDataset::MAX_TRACKING_EVENT_ROWS]), '', '', '', '']],
                $evRows
            );
        }
        $sheetDet = new Worksheet($spreadsheet, $this->sheetTitle(__('Event detail')));
        $spreadsheet->addSheet($sheetDet);
        $this->fillDataSheet($sheetDet, [
            'header' => $evDetail['header'],
            'rows' => $evRows,
        ]);

        $goals = $this->dataset->goalsSheet($siteId, $from, $to);
        $sheetGoals = new Worksheet($spreadsheet, $this->sheetTitle(__('Goals')));
        $spreadsheet->addSheet($sheetGoals);
        $this->fillDataSheet($sheetGoals, $goals);

        Storage::disk('local')->makeDirectory('exports');
        $relative = 'exports/'.$export->uuid.'.xlsx';
        $fullPath = Storage::disk('local')->path($relative);

        $writer = new Xlsx($spreadsheet);
        $writer->save($fullPath);

        $export->update([
            'status' => SiteExport::STATUS_COMPLETED,
            'file_path' => $relative,
            'completed_at' => now(),
        ]);
    }

    /**
     * @param  array{header: list<string>, rows: list<list<string|int|float>>}  $data
     */
    private function fillDataSheet(Worksheet $sheet, array $data): void
    {
        $rows = array_merge([$data['header']], $data['rows']);
        $sheet->fromArray($rows, null, 'A1', true);
    }

    private function fillInfoSheet(
        Worksheet $sheet,
        string $siteName,
        string $from,
        string $to,
        string $range,
        AnalyticsFilters $filters
    ): void {
        $lines = [
            [__('Site'), $siteName],
            [__('Period from'), $from],
            [__('Period to'), $to],
            [__('Range'), $range],
        ];
        $fa = $filters->toQueryArray();
        if ($fa === []) {
            $lines[] = [__('Filters'), __('none')];
        } else {
            $lines[] = [__('Filters'), ''];
            foreach ($fa as $k => $v) {
                $lines[] = [$k, $v];
            }
        }
        $sheet->fromArray($lines, null, 'A1', true);
    }

    private function sheetTitle(string $name): string
    {
        $invalid = ['\\', '/', '?', '*', '[', ']', ':'];
        $name = str_replace($invalid, '', $name);

        return mb_substr($name, 0, 31);
    }
}
