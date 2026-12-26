<?php
// SPDX-License-Identifier: GPL-2.0-or-later
namespace Bredc\Component\Bredcshortlinks\Administrator;
defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;

final class Batch
{
    private const FLAGS = [
        'enable'=>['published',1,'disable'], 'disable'=>['published',0,'enable'],
        'block'=>['blocked',1,'unblock'], 'unblock'=>['blocked',0,'block'],
    ];

    public function __construct(private DatabaseInterface $db) {}

    // Only revisions returned by successful conditional writes can be undone.
    public function apply(object $user, bool $admin, string $operation, array $versions): array
    {
        if (!isset(self::FLAGS[$operation]) || !$versions || count($versions)>100) {
            throw new \InvalidArgumentException();
        }
        [$column,$target,$inverse] = self::FLAGS[$operation];
        $results = $undo = [];
        $actor = (int)$user->id;
        foreach ($versions as $id=>$version) {
            $id = (int)$id;
            $results[$id] = 'DENIED';
            if ($id<1 || !is_int($version) || $version<0 || $actor<1) continue;
            try {
                if (!$user->authorise($admin?'core.admin':'core.edit.own','com_bredcshortlinks')
                    || (!$admin && ($column==='blocked' || !$user->authorise('core.create','com_bredcshortlinks')))) continue;
                $where = " WHERE id=$id AND deleted=0";
                if (!$admin) $where .= " AND owner_id=$actor AND blocked=0";
                $row = $this->db->setQuery("SELECT edit_revision,$column FROM #__bredcshortlinks_links".$where)->loadObject();
                if (!$row) continue;
                if ((int)$row->edit_revision !== $version) {
                    $results[$id]='STALE';
                    continue;
                }
                if ((int)$row->$column === $target) {
                    $results[$id]='UNCHANGED';
                    continue;
                }
                $this->db->setQuery("UPDATE #__bredcshortlinks_links SET $column=$target,edit_revision=edit_revision+1"
                    .$where." AND edit_revision=$version AND $column=".(1-$target))->execute();
                if ($this->db->getAffectedRows() !== 1) {
                    $results[$id]='STALE';
                    continue;
                }
                $results[$id]='UPDATED';
                $undo[$id]=$version+1;
            } catch (\Throwable) {
                $results[$id]='FAILED';
            }
        }
        return [$results,$undo,$inverse];
    }

    public static function csv($stream, iterable $rows, bool $admin, callable $url): void
    {
        $header=['ID','Title','Alias','Short URL','Destination','Status','Enabled','Blocked','Clicks',
            'Created UTC','Start UTC','End UTC','Last click UTC'];
        if ($admin) $header[]='Owner ID';
        fwrite($stream,"\xEF\xBB\xBF");
        fputcsv($stream,$header,',','"','',"\r\n");
        foreach ($rows as $row) {
            $cells=[$row->id,$row->title,$row->alias,$url($row->alias),$row->destination,$row->link_state,
                $row->published,$row->blocked,$row->clicks,$row->created,$row->starts_at,$row->ends_at,$row->last_click];
            if ($admin) $cells[]=$row->owner_id;
            foreach ($cells as $index=>$cell) {
                if (preg_match('/^[\p{Z}\p{C}]*[=+@\-＝＋＠－]|^[\t\r\n]/u',(string)$cell)) $cells[$index]="'".$cell;
            }
            if (fputcsv($stream,$cells,',','"','',"\r\n")===false) throw new \RuntimeException();
        }
    }
}
