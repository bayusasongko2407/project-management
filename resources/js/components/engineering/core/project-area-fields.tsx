import { useState } from 'react';
import type { Org } from '@/components/engineering/core/types';
import { PanelSection } from '@/components/engineering/core/ui';
import { FormField } from '@/components/engineering/workspace/form';

const selectClass =
    'min-h-11 w-full min-w-0 rounded-md border border-input bg-background px-3 font-normal focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-60 sm:h-9 sm:min-h-0';

export default function ProjectAreaFields({
    current,
    available,
    required = true,
}: {
    current?: Org | null;
    available: Org[];
    required?: boolean;
}) {
    const [plant, setPlant] = useState(String(current?.plant_id ?? ''));
    const [division, setDivision] = useState(
        String(current?.division_id ?? ''),
    );
    const [department, setDepartment] = useState(
        String(current?.department_id ?? ''),
    );

    const areas = [
        ...(current ? [current] : []),
        ...available.filter(
            (area) => area.department_id !== current?.department_id,
        ),
    ];
    const plants = new Map(
        areas.map((area) => [area.plant_id, area.plant_code]),
    );
    const divisions = new Map(
        areas
            .filter((area) => String(area.plant_id) === plant)
            .map((area) => [area.division_id, area.division_code]),
    );
    const departments = areas.filter(
        (area) =>
            String(area.plant_id) === plant &&
            String(area.division_id) === division,
    );

    return (
        <div className="md:col-span-2">
            <PanelSection
                title="Project Area"
                description="Pilih Plant, Divisi, dan Departemen client yang menjadi tujuan proyek."
            >
                <div className="grid gap-3 sm:grid-cols-3">
                    <FormField label={required ? 'Plant *' : 'Plant'}>
                        <select
                            required={required}
                            className={selectClass}
                            value={plant}
                            onChange={(event) => {
                                setPlant(event.target.value);
                                setDivision('');
                                setDepartment('');
                            }}
                        >
                            <option value="">Pilih Plant</option>
                            {[...plants].map(([id, code]) => (
                                <option key={id} value={id}>
                                    {code}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={required ? 'Divisi *' : 'Divisi'}>
                        <select
                            required={required}
                            disabled={!plant}
                            className={selectClass}
                            value={division}
                            onChange={(event) => {
                                setDivision(event.target.value);
                                setDepartment('');
                            }}
                        >
                            <option value="">Pilih Divisi</option>
                            {[...divisions].map(([id, code]) => (
                                <option key={id} value={id}>
                                    {code}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={required ? 'Departemen *' : 'Departemen'}>
                        <select
                            name="area_department_id"
                            required={required}
                            disabled={!division}
                            className={selectClass}
                            value={department}
                            onChange={(event) =>
                                setDepartment(event.target.value)
                            }
                        >
                            <option value="">Pilih Departemen</option>
                            {departments.map((area) => (
                                <option
                                    key={area.department_id}
                                    value={area.department_id}
                                >
                                    {area.department_name}
                                </option>
                            ))}
                        </select>
                    </FormField>
                </div>
            </PanelSection>
        </div>
    );
}
