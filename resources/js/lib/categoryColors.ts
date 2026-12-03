export type CategoryTone = {
    background: string;
    border: string;
};

const palette: CategoryTone[] = [
    { background: '#FCE8D5', border: '#F2D5B8' },
    { background: '#F8E2D8', border: '#EFCDBF' },
    { background: '#DDEFE5', border: '#C6E2D3' },
    { background: '#E9E0F5', border: '#D8CBEC' },
    { background: '#F8EBCB', border: '#EEDCB0' },
    { background: '#DFEAF8', border: '#C9DCF2' },
];

export function categoryTone(
    categoryId: number | null | undefined,
): CategoryTone {
    const index = Math.abs(Number(categoryId ?? 0)) % palette.length;

    return palette[index];
}
